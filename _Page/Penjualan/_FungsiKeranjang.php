<?php
    // Berkas pendukung: rincian sementara (transaksi_bulk) milik pengguna yang sedang mencatat penjualan.
    // Tabel ini hanya menyimpan pilihan kasir; harga, diskon otomatis, dan stok selalu dihitung ulang dari data terbaru.
    // Potongan manual yang diketik kasir dipertahankan sebagai selisih kolom diskon dengan diskon persennya.
    // Pada mode edit (id_transaksi dikirim), barang yang tidak diganti tetap memakai harga saat transaksi dibuat.
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include_once __DIR__ . "/_FungsiPenjualan.php";

    // Mengambil penjualan yang sedang diedit beserta stok yang dipakainya; null pada mode tambah
    function AmbilAsalPenjualan($Conn) {
        if (empty($_POST['id_transaksi'])) {
            return null;
        }
        $transaksi = AmbilPenjualanWajib($Conn);
        if ($transaksi['kategori_transaksi'] !== 'Penjualan') {
            PesanGagal('Retur penjualan tidak dapat diedit. Hapus returnya lalu buat kembali.');
        }
        if (!empty(AmbilReturTerkait($Conn, $transaksi))) {
            PesanGagal('Penjualan ini sudah memiliki retur sehingga tidak dapat diedit. Hapus returnya terlebih dahulu.');
        }
        $rincian = AmbilRincianPenjualan($Conn, (int)$transaksi['id_transaksi']);
        $stok    = PerubahanStok($rincian, 1);
        return [
            'transaksi' => $transaksi,
            'rincian'   => $rincian,
            'barang'    => GabungPerubahanStok($stok, 'id_barang'),
            'batch'     => GabungPerubahanStok($stok, 'id_barang_bacth')
        ];
    }

    // Membaca waktu transaksi dari form (UTC); $lama berisi transaksi yang sedang diedit
    function AmbilWaktuTransaksi($lama = null) {
        if ($lama === null && ($_POST['waktu_sekarang'] ?? '') === '1') {
            // Selama pengguna tidak mengubah tanggal, waktu transaksi memakai waktu sekarang
            return WaktuUtc();
        }
        if ($lama !== null && ($_POST['datetime_transaksi'] ?? '') === UtcKeLokal($lama['datetime_transaksi'], 'Y-m-d\TH:i')) {
            // Form tidak memuat detik; waktu yang tidak diubah tetap memakai waktu aslinya
            return $lama['datetime_transaksi'];
        }
        return AmbilInputWaktu('datetime_transaksi', 'Tanggal dan jam transaksi');
    }

    // Membaca persen PPN dari form; kosong berarti tanpa PPN
    function AmbilInputPpn() {
        $teks = is_string($_POST['ppn_persen'] ?? null) ? trim($_POST['ppn_persen']) : '';
        $ppn  = $teks === '' ? 0.0 : BacaDesimal($teks);
        if ($ppn === null || $ppn > 100) {
            PesanGagal('PPN harus berupa angka 0 sampai 100 dengan maksimal 2 angka desimal.');
        }
        return $ppn;
    }

    // Membaca member, waktu, dan PPN dari form karena ketiganya menentukan diskon dan total tagihan
    function AmbilKonteksPenjualan($Conn) {
        $asal = AmbilAsalPenjualan($Conn);
        $lama = $asal['transaksi'] ?? null;
        $waktu = AmbilWaktuTransaksi($lama);
        $id      = is_string($_POST['id_anggota'] ?? null) ? (int)$_POST['id_anggota'] : 0;
        $anggota = null;
        if ($lama !== null && ($_POST['id_anggota'] ?? '') === '0' && empty($lama['id_anggota']) && trim((string)$lama['nama_anggota']) !== '') {
            // Member yang datanya sudah dihapus dipertahankan namanya
            $anggota = ['id_anggota' => null, 'nama' => $lama['nama_anggota'], 'status' => ''];
        } elseif ($id > 0) {
            $anggota = AmbilBaris($Conn, 'anggota', 'id_anggota', (string)$id);
            if (empty($anggota) || ($anggota['status'] !== 'Aktif' && $id !== (int)($lama['id_anggota'] ?? 0))) {
                PesanGagal('Member tidak ditemukan atau sudah tidak aktif. Pilih member lain.');
            }
        }
        $ppn = AmbilInputPpn();

        // Diskon lama dipertahankan selama member dan waktu transaksinya tidak diganti
        $tetap = $lama !== null && $waktu === $lama['datetime_transaksi'] && ($anggota === null) === (trim((string)$lama['nama_anggota']) === '') && (int)($anggota['id_anggota'] ?? 0) === (int)$lama['id_anggota'];
        return ['waktu' => $waktu, 'tanggal' => UtcKeLokal($waktu, 'Y-m-d'), 'anggota' => $anggota, 'member_aktif' => ($anggota['status'] ?? '') === 'Aktif', 'ppn' => $ppn, 'asal' => $asal, 'diskon_tetap' => $tetap];
    }

    // ID transaksi yang sedang diedit; null pada mode tambah agar draft keduanya tidak tercampur
    function IdDraft($konteks) {
        return isset($konteks['asal']) ? (int)$konteks['asal']['transaksi']['id_transaksi'] : null;
    }

    // Mengambil isi keranjang milik pengguna; $kunci = true menahan barisnya sampai transaksi database selesai.
    // $kategori membedakan keranjang Penjualan dan Pembelian. Indeks ditentukan agar keranjang pengguna lain tidak ikut terkunci.
    function AmbilKeranjang($Conn, $id_akses, $id_draft, $kunci = false, $kategori = 'Penjualan') {
        $stmt = $Conn->prepare("SELECT /*+ INDEX(transaksi_bulk idx_bulk_akses_kategori) */ * FROM transaksi_bulk WHERE id_akses = ? AND kategori = ? AND id_transaksi <=> ? ORDER BY id_transaksi_bulk ASC" . ($kunci ? ' FOR UPDATE' : ''));
        $stmt->bind_param("isi", $id_akses, $kategori, $id_draft);
        $stmt->execute();
        $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $daftar;
    }

    // Mengambil satu baris keranjang milik pengguna; null jika tidak ditemukan
    function AmbilBarisKeranjang($Conn, $id_akses, $id_draft, $id) {
        return array_column(AmbilKeranjang($Conn, $id_akses, $id_draft), null, 'id_transaksi_bulk')[(int)$id] ?? null;
    }

    // Mengambil batch yang dapat dipilih; pada mode edit, QTY yang dipakai transaksi lama dianggap tersedia kembali
    function BatchPenjualan($Conn, $id_barang, $konteks) {
        $daftar = array_column(BatchDapatDijual($Conn, $id_barang, $konteks['tanggal']), null, 'id_barang_bacth');
        foreach ($konteks['asal']['batch'] ?? [] as $id_batch => $jumlah) {
            $batch = $daftar[$id_batch] ?? AmbilBaris($Conn, 'barang_bacth', 'id_barang_bacth', (string)$id_batch);
            if (!empty($batch) && (int)($batch['id_barang'] ?? $id_barang) === (int)$id_barang) {
                $batch['qty_batch']  = round((float)$batch['qty_batch'] + $jumlah, 2);
                $daftar[$id_batch] = $batch;
            }
        }
        usort($daftar, fn($a, $b) => [$a['expired_date'], (int)$a['id_barang_bacth']] <=> [$b['expired_date'], (int)$b['id_barang_bacth']]);
        return $daftar;
    }

    // Mencari rincian lama yang harganya dipertahankan; null jika baris memakai kategori harga atau bukan mode edit
    function RincianAsal($baris, $konteks) {
        if (!isset($konteks['asal']) || !empty($baris['id_barang_kategori_harga'])) {
            return null;
        }
        foreach ($konteks['asal']['rincian'] as $lama) {
            if ((int)$lama['id_barang'] === (int)$baris['id_barang'] && $lama['satuan'] === $baris['satuan'] && (float)$lama['konversi'] === (float)$baris['konversi'] && (int)$lama['harga'] === (int)($baris['harga'] ?? 0)) {
                return $lama;
            }
        }
        return null;
    }

    // Menghitung harga, diskon, dan pemeriksaan satu baris; kolom galat berisi alasan jika baris tidak dapat dijual
    function HitungBarisKeranjang($Conn, $barang, $baris, $konteks) {
        $galat    = '';
        $lama     = RincianAsal($baris, $konteks);
        $konversi = $lama === null ? (SatuanJual($Conn, $barang)[$baris['satuan']] ?? null) : (float)$lama['konversi'];
        $harga    = $lama === null ? HargaJual($Conn, (int)$barang['id_barang'], (int)$baris['id_barang_kategori_harga']) : (int)$lama['harga'] / $konversi;
        if ($konversi === null) {
            $galat = 'Satuan ' . $baris['satuan'] . ' sudah tidak tersedia.';
        } elseif ($harga === null) {
            $galat = 'Harga jual yang dipilih sudah tidak tersedia.';
        } elseif ($harga * $konversi * (float)$baris['qty'] > BATAS_ANGKA_BARANG) {
            $galat = 'Subtotal melebihi 13 digit.';
        }
        $batch = null;
        if (!empty($baris['id_barang_bacth'])) {
            $batch = array_column(BatchPenjualan($Conn, (int)$barang['id_barang'], $konteks), null, 'id_barang_bacth')[(int)$baris['id_barang_bacth']] ?? null;
            if ($batch === null && $galat === '') {
                $galat = 'Batch yang dipilih sudah habis, kedaluwarsa, atau tidak tersedia.';
            }
        }
        $hargaSatuan = $galat === '' ? (int)round($harga * $konversi) : 0;
        $diskon      = $lama !== null && $konteks['diskon_tetap'] ? (int)$lama['diskon_persen'] : DiskonBerlaku($Conn, (int)$barang['id_barang'], $konteks['waktu'], $konteks['member_aktif']);
        $hitung      = HitungRincian($hargaSatuan, $baris['qty'], $diskon);

        // Potongan manual ditambahkan setelah diskon otomatis dan tidak boleh melebihi sisa nilai rinciannya
        $manual = (int)($baris['diskon_manual'] ?? DiskonManual($baris));
        if ($galat === '' && $manual > $hitung['total']) {
            $galat = 'Diskon manual ' . $barang['nama_barang'] . ' melebihi nilai rincian. Maksimal ' . TampilRupiah($hitung['total']) . '.';
        }
        if ($galat === '') {
            $hitung['diskon_rp'] += $manual;
            $hitung['total']     -= $manual;
        }
        return array_merge($baris, [
            'kode_barang'   => $barang['kode_barang'],
            'nama_barang'   => $barang['nama_barang'],
            'harga_beli'    => $lama === null ? $barang['harga_beli'] : $lama['harga_beli'],
            'konversi'      => $konversi ?? (float)$baris['konversi'],
            'harga'         => $hargaSatuan,
            'diskon_persen' => $diskon,
            'no_batch'      => $batch['no_batch'] ?? null,
            'galat'         => $galat
        ], $hitung);
    }

    // Menghitung seluruh keranjang beserta PPN dan memeriksa kecukupan stok gabungan setiap barang dan batch
    function HitungKeranjang($Conn, $daftar, $konteks) {
        $hasil = [];
        $butuh = ['barang' => [], 'batch' => []];
        $stok  = ['barang' => [], 'batch' => []];
        foreach ($daftar as $baris) {
            $barang = AmbilBaris($Conn, 'barang', 'id_barang', (string)$baris['id_barang']);
            if (empty($barang)) {
                continue;
            }
            $baris   = HitungBarisKeranjang($Conn, $barang, $baris, $konteks);
            $hasil[] = $baris;
            $jumlah  = (float)$baris['qty'] * (float)$baris['konversi'];
            $id      = (int)$baris['id_barang'];
            $butuh['barang'][$id] = round(($butuh['barang'][$id] ?? 0) + $jumlah, 2);
            $stok['barang'][$id]  = round((float)$barang['stok_barang'] + ($konteks['asal']['barang'][$id] ?? 0), 2);
            if ($baris['no_batch'] !== null) {
                $id_batch = (int)$baris['id_barang_bacth'];
                $butuh['batch'][$id_batch] = round(($butuh['batch'][$id_batch] ?? 0) + $jumlah, 2);
                $stok['batch'][$id_batch]  ??= round((float)AmbilBaris($Conn, 'barang_bacth', 'id_barang_bacth', (string)$id_batch)['qty_batch'] + ($konteks['asal']['batch'][$id_batch] ?? 0), 2);
            }
        }
        foreach ($hasil as $i => $baris) {
            $id       = (int)$baris['id_barang'];
            $id_batch = $baris['no_batch'] === null ? 0 : (int)$baris['id_barang_bacth'];
            if ($baris['galat'] !== '') {
                continue;
            }
            if ($butuh['barang'][$id] > $stok['barang'][$id]) {
                $hasil[$i]['galat'] = 'Stok ' . $baris['nama_barang'] . ' tidak cukup. Tersedia ' . FormatAngka($stok['barang'][$id]) . ', dibutuhkan ' . FormatAngka($butuh['barang'][$id]) . ' dalam satuan utama.';
            } elseif ($id_batch > 0 && $butuh['batch'][$id_batch] > $stok['batch'][$id_batch]) {
                $hasil[$i]['galat'] = 'QTY batch ' . $baris['no_batch'] . ' tidak cukup. Tersedia ' . FormatAngka($stok['batch'][$id_batch]) . ', dibutuhkan ' . FormatAngka($butuh['batch'][$id_batch]) . ' dalam satuan utama.';
            }
        }

        // Rincian lama yang barangnya sudah dihapus tetap ikut dihitung karena tidak dapat dipilih kembali
        foreach ($konteks['asal']['rincian'] ?? [] as $lama) {
            if (empty($lama['id_barang'])) {
                $hasil[] = array_merge($lama, ['id_transaksi_bulk' => 0, 'galat' => '']);
            }
        }
        foreach (BagiPpn(array_column($hasil, 'total'), $konteks['ppn']) as $i => $ppn) {
            $hasil[$i]['ppn_rp'] = $ppn;
        }
        $total = array_sum(array_column($hasil, 'total'));
        $ppn   = array_sum(array_column($hasil, 'ppn_rp'));
        return [
            'baris'  => $hasil,
            'total'  => $total,
            'ppn_rp' => $ppn,
            'jumlah' => $total + $ppn,
            'galat'  => array_values(array_filter(array_unique(array_column($hasil, 'galat'))))
        ];
    }

    // Menambah atau mengubah satu baris keranjang, lalu membatalkannya jika tidak dapat dijual.
    // Baris baru dengan barang, harga, satuan, dan batch yang sama digabung dengan baris yang sudah ada, termasuk diskon manualnya.
    function SimpanBarisKeranjang($Conn, $id_akses, $barang, $pilihan, $konteks, $id_baris = 0) {
        $id_draft = IdDraft($konteks);
        $pilihan['diskon_manual'] ??= 0;
        $Conn->begin_transaction();
        $keranjang = AmbilKeranjang($Conn, $id_akses, $id_draft, true);
        if ($id_baris > 0 && !in_array($id_baris, array_map('intval', array_column($keranjang, 'id_transaksi_bulk')), true)) {
            BatalKeranjang($Conn, 'Rincian tidak ditemukan. Mungkin sudah dihapus atau transaksinya sudah disimpan.');
        }
        if ($id_baris === 0) {
            foreach ($keranjang as $baris) {
                if ((int)$baris['id_barang'] === (int)$barang['id_barang'] && (int)$baris['id_barang_kategori_harga'] === $pilihan['id_barang_kategori_harga'] && $baris['satuan'] === $pilihan['satuan'] && (int)$baris['id_barang_bacth'] === (int)$pilihan['id_barang_bacth']) {
                    $id_baris       = (int)$baris['id_transaksi_bulk'];
                    $pilihan['qty'] = round($pilihan['qty'] + (float)$baris['qty'], 2);
                    $pilihan['diskon_manual'] += DiskonManual($baris);
                    break;
                }
            }
        }
        if ($id_baris === 0 && count($keranjang) >= MAKSIMAL_RINCIAN) {
            BatalKeranjang($Conn, 'Rincian maksimal ' . MAKSIMAL_RINCIAN . ' baris dalam satu transaksi.');
        }
        if ($pilihan['qty'] > BATAS_ANGKA_BARANG) {
            BatalKeranjang($Conn, 'QTY terlalu besar.');
        }

        // Harga 0 berarti mempertahankan harga transaksi lama, hanya untuk barang dan satuan yang sama
        $tersimpan   = array_column($keranjang, null, 'id_transaksi_bulk')[$id_baris] ?? ['konversi' => 1, 'harga' => 0];
        $pilihan     = $pilihan + ['id_barang' => (int)$barang['id_barang'], 'konversi' => $tersimpan['konversi'], 'harga' => $tersimpan['harga']];
        if ($pilihan['id_barang_kategori_harga'] === 0 && (!empty($tersimpan['id_barang_kategori_harga']) || RincianAsal($pilihan, $konteks) === null)) {
            BatalKeranjang($Conn, 'Harga saat transaksi hanya berlaku untuk barang dan satuan yang sama. Pilih kategori harga.');
        }

        // Nilai rupiah ikut disimpan sebagai catatan; harga dan konversinya menandai rincian lama pada mode edit
        $hitung   = HitungBarisKeranjang($Conn, $barang, $pilihan, $konteks);
        if ($hitung['galat'] !== '') {
            BatalKeranjang($Conn, $hitung['galat']);
        }
        $id_harga = $pilihan['id_barang_kategori_harga'] ?: null;
        $id_batch = $pilihan['id_barang_bacth'] ?: null;
        $qty      = number_format($pilihan['qty'], 2, '.', '');
        $konversi = number_format($hitung['konversi'], 2, '.', '');
        if ($id_baris > 0) {
            $stmt = $Conn->prepare("UPDATE transaksi_bulk SET id_barang = ?, nama_barang = ?, id_barang_bacth = ?, id_barang_kategori_harga = ?, satuan = ?, konversi = ?, qty = ?, harga = ?, diskon_persen = ?, diskon = ?, subtotal = ? WHERE id_transaksi_bulk = ?");
            $stmt->bind_param("isiisssiiiii", $barang['id_barang'], $barang['nama_barang'], $id_batch, $id_harga, $pilihan['satuan'], $konversi, $qty, $hitung['harga'], $hitung['diskon_persen'], $hitung['diskon_rp'], $hitung['total'], $id_baris);
        } else {
            $stmt = $Conn->prepare("INSERT INTO transaksi_bulk (id_akses, id_transaksi, kategori, id_barang, nama_barang, id_barang_bacth, id_barang_kategori_harga, satuan, konversi, qty, harga, diskon_persen, diskon, subtotal) VALUES (?, ?, 'Penjualan', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iiisiisssiiii", $id_akses, $id_draft, $barang['id_barang'], $barang['nama_barang'], $id_batch, $id_harga, $pilihan['satuan'], $konversi, $qty, $hitung['harga'], $hitung['diskon_persen'], $hitung['diskon_rp'], $hitung['total']);
        }
        $stmt->execute();
        $id_baris = $id_baris > 0 ? $id_baris : $Conn->insert_id;
        $stmt->close();

        // Periksa baris ini bersama baris lain yang memakai stok yang sama
        $hasil = array_column(HitungKeranjang($Conn, AmbilKeranjang($Conn, $id_akses, $id_draft), $konteks)['baris'], 'galat', 'id_transaksi_bulk');
        if ($hasil[$id_baris] !== '') {
            BatalKeranjang($Conn, $hasil[$id_baris]);
        }
        $Conn->commit();
    }

    // Membatalkan transaksi database lalu menampilkan alasannya
    function BatalKeranjang($Conn, $pesan) {
        $Conn->rollback();
        PesanGagal($pesan);
    }

    // Menjalankan penyimpanan rincian; diulang jika bertabrakan (deadlock) dengan pengguna lain yang mengisi keranjang bersamaan.
    // Aman diulang karena MySQL sudah membatalkan seluruh transaksi database yang terkena deadlock.
    function UlangiSaatDeadlock($Conn, $simpan) {
        for ($percobaan = 1; ; $percobaan++) {
            try {
                return $simpan();
            } catch (mysqli_sql_exception $e) {
                $Conn->rollback();
                if ($e->getCode() !== 1213 || $percobaan >= 5) {
                    throw $e;
                }
                usleep(random_int(10, 50) * 1000 * $percobaan);
            }
        }
    }

    // Menghapus seluruh isi keranjang milik pengguna
    function KosongkanKeranjang($Conn, $id_akses, $id_draft, $kategori = 'Penjualan') {
        $stmt = $Conn->prepare("DELETE /*+ INDEX(transaksi_bulk idx_bulk_akses_kategori) */ FROM transaksi_bulk WHERE id_akses = ? AND kategori = ? AND id_transaksi <=> ?");
        $stmt->bind_param("isi", $id_akses, $kategori, $id_draft);
        $stmt->execute();
        $stmt->close();
    }

    // Menyalin rincian penjualan ke keranjang edit; draft edit sebelumnya diganti agar selalu dimulai dari data tersimpan
    function SiapkanKeranjangEdit($Conn, $id_akses, $asal) {
        $id_draft = (int)$asal['transaksi']['id_transaksi'];
        $Conn->begin_transaction();
        KosongkanKeranjang($Conn, $id_akses, $id_draft);
        $stmt = $Conn->prepare("INSERT INTO transaksi_bulk (id_akses, id_transaksi, kategori, id_barang, nama_barang, id_barang_bacth, satuan, konversi, qty, harga, diskon_persen, diskon, subtotal) VALUES (?, ?, 'Penjualan', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($asal['rincian'] as $lama) {
            if (!empty($lama['id_barang'])) {
                $stmt->bind_param("iiisisssiiii", $id_akses, $id_draft, $lama['id_barang'], $lama['nama_barang'], $lama['id_barang_bacth'], $lama['satuan'], $lama['konversi'], $lama['qty'], $lama['harga'], $lama['diskon_persen'], $lama['diskon_rp'], $lama['total']);
                $stmt->execute();
            }
        }
        $stmt->close();
        $Conn->commit();
    }

    // Membaca keterangan dan isian pembayaran dari form tambah atau edit
    function AmbilInputBayar($Conn) {
        $keterangan = is_string($_POST['keterangan'] ?? null) ? trim(str_replace("\r\n", "\n", $_POST['keterangan'])) : '';
        if (mb_strlen($keterangan, 'UTF-8') > 255) {
            PesanGagal('Keterangan maksimal 255 karakter.');
        }
        $cash = trim(is_string($_POST['cash'] ?? null) ? $_POST['cash'] : '') === '' ? 0.0 : BacaRupiah($_POST['cash']);
        if ($cash === null) {
            PesanGagal('Cash harus berupa angka bulat dan maksimal 13 digit.');
        }
        return [
            'keterangan' => $keterangan === '' ? null : $keterangan,
            'cash'       => (int)$cash,
            'metode'     => in_array($_POST['metode'] ?? '', DaftarMetode($Conn), true) ? $_POST['metode'] : null,
            'id_kas'     => is_string($_POST['id_kas'] ?? null) ? (int)$_POST['id_kas'] : 0
        ];
    }

    // Menghitung ulang keranjang saat menyimpan; total yang berbeda dari layar harus diperiksa kasir lebih dulu
    function PeriksaKeranjang($Conn, $isi, $konteks) {
        $keranjang = HitungKeranjang($Conn, $isi, $konteks);
        if (empty($keranjang['baris'])) {
            BatalKeranjang($Conn, 'Belum ada rincian barang. Jika transaksi ini baru saja disimpan, periksa daftar penjualan.');
        }
        if (!empty($keranjang['galat'])) {
            BatalKeranjang($Conn, implode(' ', $keranjang['galat']));
        }
        if ($keranjang['jumlah'] > BATAS_ANGKA_BARANG) {
            BatalKeranjang($Conn, 'Total tagihan melebihi 13 digit.');
        }
        if ((string)$keranjang['jumlah'] !== ($_POST['jumlah_tampil'] ?? null)) {
            BatalKeranjang($Conn, 'Total tagihan berubah menjadi ' . TampilJumlahKas($keranjang['jumlah']) . ' karena harga, diskon, atau rincian baru saja diperbarui. Periksa kembali lalu simpan ulang.');
        }
        return $keranjang;
    }

    // Menentukan pembayaran, kembalian, piutang, dan tempo; $kas = null jika pembayarannya diatur lewat modal Pembayaran
    function SusunTagihanPenjualan($Conn, $jumlah, $input, $konteks, $kas) {
        $tagihan = HitungPembayaran($jumlah, $input['cash']);
        if ($kas !== null && $tagihan['pembayaran'] > 0) {
            if ($input['metode'] === null) {
                BatalKeranjang($Conn, 'Metode pembayaran belum dipilih.');
            }
            if (!isset($kas[$input['id_kas']])) {
                BatalKeranjang($Conn, 'Kas belum dipilih atau sudah dihapus.');
            }
        }
        $tagihan['tempo'] = null;
        if ($tagihan['selisih'] > 0) {
            if ($konteks['anggota'] === null) {
                BatalKeranjang($Conn, 'Pembayaran kurang ' . TampilJumlahKas($tagihan['selisih']) . '. Piutang hanya untuk member, sedangkan pembeli umum harus lunas.');
            }
            $tagihan['tempo'] = AmbilInputTempo($konteks['waktu']);
        }
        $tagihan['status'] = $tagihan['selisih'] > 0 ? 'Piutang' : 'Lunas';
        return $tagihan;
    }
?>
