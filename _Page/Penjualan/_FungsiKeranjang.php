<?php
    // Berkas pendukung: rincian sementara (transaksi_bulk) milik pengguna yang sedang mencatat penjualan.
    // Tabel ini hanya menyimpan pilihan kasir; harga, diskon, dan stok selalu dihitung ulang dari data terbaru.
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include_once __DIR__ . "/_FungsiPenjualan.php";

    // Membaca member, waktu, dan PPN dari form karena ketiganya menentukan diskon dan total tagihan
    function AmbilKonteksPenjualan($Conn) {
        // Selama kasir tidak mengubah tanggal, waktu transaksi memakai waktu sekarang
        $waktu   = ($_POST['waktu_sekarang'] ?? '') === '1' ? WaktuUtc() : AmbilInputWaktu('datetime_transaksi', 'Tanggal dan jam transaksi');
        $id      = is_string($_POST['id_anggota'] ?? null) ? (int)$_POST['id_anggota'] : 0;
        $anggota = null;
        if ($id > 0) {
            $anggota = AmbilBaris($Conn, 'anggota', 'id_anggota', (string)$id);
            if (empty($anggota) || $anggota['status'] !== 'Aktif') {
                PesanGagal('Member tidak ditemukan atau sudah tidak aktif. Pilih member lain.');
            }
        }
        $teksPpn = is_string($_POST['ppn_persen'] ?? null) ? trim($_POST['ppn_persen']) : '';
        $ppn     = $teksPpn === '' ? 0.0 : BacaDesimal($teksPpn);
        if ($ppn === null || $ppn > 100) {
            PesanGagal('PPN harus berupa angka 0 sampai 100 dengan maksimal 2 angka desimal.');
        }
        return ['waktu' => $waktu, 'tanggal' => UtcKeLokal($waktu, 'Y-m-d'), 'anggota' => $anggota, 'ppn' => $ppn];
    }

    // Mengambil isi keranjang milik pengguna; $kunci = true menahan barisnya sampai transaksi database selesai
    function AmbilKeranjang($Conn, $id_akses, $kunci = false) {
        $stmt = $Conn->prepare("SELECT * FROM transaksi_bulk WHERE id_akses = ? AND kategori = 'Penjualan' AND id_transaksi IS NULL ORDER BY id_transaksi_bulk ASC" . ($kunci ? ' FOR UPDATE' : ''));
        $stmt->bind_param("i", $id_akses);
        $stmt->execute();
        $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $daftar;
    }

    // Mengambil satu baris keranjang milik pengguna; null jika tidak ditemukan
    function AmbilBarisKeranjang($Conn, $id_akses, $id) {
        return array_column(AmbilKeranjang($Conn, $id_akses), null, 'id_transaksi_bulk')[(int)$id] ?? null;
    }

    // Menghitung harga, diskon, dan pemeriksaan satu baris; kolom galat berisi alasan jika baris tidak dapat dijual
    function HitungBarisKeranjang($Conn, $barang, $baris, $konteks) {
        $galat    = '';
        $konversi = SatuanJual($Conn, $barang)[$baris['satuan']] ?? null;
        $harga    = HargaJual($Conn, (int)$barang['id_barang'], (int)$baris['id_barang_kategori_harga']);
        if ($konversi === null) {
            $galat = 'Satuan ' . $baris['satuan'] . ' sudah tidak tersedia.';
        } elseif ($harga === null) {
            $galat = 'Harga jual yang dipilih sudah tidak tersedia.';
        } elseif ($harga * $konversi * (float)$baris['qty'] > BATAS_ANGKA_BARANG) {
            $galat = 'Subtotal melebihi 13 digit.';
        }
        $batch = null;
        if (!empty($baris['id_barang_bacth'])) {
            $batch = array_column(BatchDapatDijual($Conn, (int)$barang['id_barang'], $konteks['tanggal']), null, 'id_barang_bacth')[(int)$baris['id_barang_bacth']] ?? null;
            if ($batch === null && $galat === '') {
                $galat = 'Batch yang dipilih sudah habis, kedaluwarsa, atau tidak tersedia.';
            }
        }
        $hargaSatuan = $galat === '' ? (int)round($harga * $konversi) : 0;
        $diskon      = DiskonBerlaku($Conn, (int)$barang['id_barang'], $konteks['waktu'], $konteks['anggota'] !== null);
        return array_merge($baris, [
            'kode_barang'   => $barang['kode_barang'],
            'nama_barang'   => $barang['nama_barang'],
            'harga_beli'    => $barang['harga_beli'],
            'konversi'      => $konversi ?? (float)$baris['konversi'],
            'harga'         => $hargaSatuan,
            'diskon_persen' => $diskon,
            'no_batch'      => $batch['no_batch'] ?? null,
            'galat'         => $galat
        ], HitungRincian($hargaSatuan, $baris['qty'], $diskon));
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
            $stok['barang'][$id]  = (float)$barang['stok_barang'];
            if ($baris['no_batch'] !== null) {
                $id_batch = (int)$baris['id_barang_bacth'];
                $butuh['batch'][$id_batch] = round(($butuh['batch'][$id_batch] ?? 0) + $jumlah, 2);
                $stok['batch'][$id_batch]  ??= (float)AmbilBaris($Conn, 'barang_bacth', 'id_barang_bacth', (string)$id_batch)['qty_batch'];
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
    // Baris baru dengan barang, harga, satuan, dan batch yang sama digabung dengan baris yang sudah ada.
    function SimpanBarisKeranjang($Conn, $id_akses, $barang, $pilihan, $konteks, $id_baris = 0) {
        $Conn->begin_transaction();
        $keranjang = AmbilKeranjang($Conn, $id_akses, true);
        if ($id_baris > 0 && !in_array($id_baris, array_map('intval', array_column($keranjang, 'id_transaksi_bulk')), true)) {
            BatalKeranjang($Conn, 'Rincian tidak ditemukan. Mungkin sudah dihapus atau transaksinya sudah disimpan.');
        }
        if ($id_baris === 0) {
            foreach ($keranjang as $baris) {
                if ((int)$baris['id_barang'] === (int)$barang['id_barang'] && (int)$baris['id_barang_kategori_harga'] === $pilihan['id_barang_kategori_harga'] && $baris['satuan'] === $pilihan['satuan'] && (int)$baris['id_barang_bacth'] === (int)$pilihan['id_barang_bacth']) {
                    $id_baris       = (int)$baris['id_transaksi_bulk'];
                    $pilihan['qty'] = round($pilihan['qty'] + (float)$baris['qty'], 2);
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

        // Nilai rupiah ikut disimpan sebagai catatan, tetapi tidak dipakai saat transaksi disimpan
        $hitung   = HitungBarisKeranjang($Conn, $barang, $pilihan + ['konversi' => 1], $konteks);
        $id_batch = $pilihan['id_barang_bacth'] ?: null;
        $qty      = number_format($pilihan['qty'], 2, '.', '');
        $konversi = number_format($hitung['konversi'], 2, '.', '');
        if ($id_baris > 0) {
            $stmt = $Conn->prepare("UPDATE transaksi_bulk SET id_barang = ?, nama_barang = ?, id_barang_bacth = ?, id_barang_kategori_harga = ?, satuan = ?, konversi = ?, qty = ?, harga = ?, diskon_persen = ?, diskon = ?, subtotal = ? WHERE id_transaksi_bulk = ?");
            $stmt->bind_param("isiisssiiiii", $barang['id_barang'], $barang['nama_barang'], $id_batch, $pilihan['id_barang_kategori_harga'], $pilihan['satuan'], $konversi, $qty, $hitung['harga'], $hitung['diskon_persen'], $hitung['diskon_rp'], $hitung['total'], $id_baris);
        } else {
            $stmt = $Conn->prepare("INSERT INTO transaksi_bulk (id_akses, kategori, id_barang, nama_barang, id_barang_bacth, id_barang_kategori_harga, satuan, konversi, qty, harga, diskon_persen, diskon, subtotal) VALUES (?, 'Penjualan', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iisiisssiiii", $id_akses, $barang['id_barang'], $barang['nama_barang'], $id_batch, $pilihan['id_barang_kategori_harga'], $pilihan['satuan'], $konversi, $qty, $hitung['harga'], $hitung['diskon_persen'], $hitung['diskon_rp'], $hitung['total']);
        }
        $stmt->execute();
        $id_baris = $id_baris > 0 ? $id_baris : $Conn->insert_id;
        $stmt->close();

        // Periksa baris ini bersama baris lain yang memakai stok yang sama
        $hasil = array_column(HitungKeranjang($Conn, AmbilKeranjang($Conn, $id_akses), $konteks)['baris'], 'galat', 'id_transaksi_bulk');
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

    // Menghapus seluruh isi keranjang milik pengguna
    function KosongkanKeranjang($Conn, $id_akses) {
        $stmt = $Conn->prepare("DELETE FROM transaksi_bulk WHERE id_akses = ? AND kategori = 'Penjualan' AND id_transaksi IS NULL");
        $stmt->bind_param("i", $id_akses);
        $stmt->execute();
        $stmt->close();
    }
?>
