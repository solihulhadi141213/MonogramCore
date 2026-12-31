<?php
    // Berkas pendukung: rincian sementara (transaksi_bulk) milik pengguna yang sedang mencatat pembelian.
    // Harga dan diskon diketik pengguna sehingga ikut disimpan, sedangkan satuan, batch, dan totalnya selalu diperiksa ulang.
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include_once __DIR__ . "/_FungsiPembelian.php";
    include_once __DIR__ . "/../Penjualan/_FungsiKeranjang.php";

    // Mengambil pembelian yang sedang diedit beserta rincian lamanya; null pada mode tambah
    function AmbilAsalPembelian($Conn) {
        if (empty($_POST['id_transaksi'])) {
            return null;
        }
        $transaksi = AmbilPembelianWajib($Conn);
        PeriksaUbahPembelian($Conn, $transaksi, 'diedit');
        return ['transaksi' => $transaksi, 'rincian' => AmbilRincianPenjualan($Conn, (int)$transaksi['id_transaksi'])];
    }

    // Menyalin rincian pembelian ke keranjang edit; draft edit sebelumnya diganti agar selalu dimulai dari data tersimpan
    function SiapkanKeranjangBeli($Conn, $id_akses, $asal) {
        $id_draft = (int)$asal['transaksi']['id_transaksi'];
        $Conn->begin_transaction();
        KosongkanKeranjang($Conn, $id_akses, $id_draft, 'Pembelian');
        $stmt = $Conn->prepare("INSERT INTO transaksi_bulk (id_akses, id_transaksi, kategori, id_barang, nama_barang, id_barang_bacth, satuan, konversi, qty, harga, diskon_persen, diskon, subtotal) VALUES (?, ?, 'Pembelian', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($asal['rincian'] as $lama) {
            if (!empty($lama['id_barang'])) {
                $stmt->bind_param("iiisisssiiii", $id_akses, $id_draft, $lama['id_barang'], $lama['nama_barang'], $lama['id_barang_bacth'], $lama['satuan'], $lama['konversi'], $lama['qty'], $lama['harga'], $lama['diskon_persen'], $lama['diskon_rp'], $lama['total']);
                $stmt->execute();
            }
        }
        $stmt->close();
        $Conn->commit();
    }

    // Membaca supplier, nomor faktur, waktu, dan PPN dari form; supplier boleh kosong sampai transaksi disimpan
    function AmbilKonteksPembelian($Conn) {
        $asal     = AmbilAsalPembelian($Conn);
        $lama     = $asal['transaksi'] ?? null;
        $id       = is_string($_POST['id_supplier'] ?? null) ? (int)$_POST['id_supplier'] : 0;
        $supplier = $id > 0 ? AmbilBaris($Conn, 'supplier', 'id_supplier', (string)$id) : null;
        if ($lama !== null && ($_POST['id_supplier'] ?? '') === '0' && empty($lama['id_supplier'])) {
            // Supplier yang datanya sudah dihapus dipertahankan namanya
            $supplier = ['id_supplier' => null, 'nama_supplier' => $lama['nama_supplier']];
        }
        if ($id > 0 && empty($supplier)) {
            PesanGagal('Supplier tidak ditemukan. Pilih supplier lain.');
        }
        $faktur = is_string($_POST['nomor_faktur'] ?? null) ? trim($_POST['nomor_faktur']) : '';
        if (!mb_check_encoding($faktur, 'UTF-8') || mb_strlen($faktur, 'UTF-8') > 100) {
            PesanGagal('Nomor faktur maksimal 100 karakter.');
        }
        $waktu = AmbilWaktuTransaksi($lama);
        return ['waktu' => $waktu, 'tanggal' => UtcKeLokal($waktu, 'Y-m-d'), 'supplier' => $supplier, 'nomor_faktur' => $faktur === '' ? null : $faktur, 'ppn' => AmbilInputPpn(), 'asal' => $asal];
    }

    // Mencari pembelian lain dari supplier yang sama dengan nomor faktur yang sama; mengembalikan kodenya
    function FakturSudahAda($Conn, $konteks) {
        if ($konteks['supplier'] === null || $konteks['nomor_faktur'] === null) {
            return null;
        }
        $stmt = $Conn->prepare("SELECT kode_transaksi FROM transaksi WHERE kategori_transaksi = 'Pembelian' AND id_supplier = ? AND nomor_faktur = ? AND id_transaksi <> ? ORDER BY id_transaksi DESC LIMIT 1");
        $id_draft = (int)IdDraft($konteks);
        $stmt->bind_param("isi", $konteks['supplier']['id_supplier'], $konteks['nomor_faktur'], $id_draft);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $data['kode_transaksi'] ?? null;
    }

    // Mengambil harga pembelian terakhir sebuah barang dari supplier yang sama, selain transaksi yang sedang diedit; null jika belum pernah
    function HargaBeliTerakhir($Conn, $id_barang, $konteks) {
        $supplier = $konteks['supplier'];
        $id_draft = (int)IdDraft($konteks);
        if ($supplier === null) {
            return null;
        }
        $stmt = $Conn->prepare("SELECT r.harga, r.satuan, r.konversi, t.datetime_transaksi FROM transaksi_rincian r JOIN transaksi t ON t.id_transaksi = r.id_transaksi
            WHERE t.kategori_transaksi = 'Pembelian' AND t.id_supplier = ? AND r.id_barang = ? AND t.id_transaksi <> ? ORDER BY t.datetime_transaksi DESC, t.id_transaksi DESC, r.id_transaksi_rincian DESC LIMIT 1");
        $stmt->bind_param("iii", $supplier['id_supplier'], $id_barang, $id_draft);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $data;
    }

    // Menentukan isian awal harga beli per satuan utama: harga pokok, atau harga terakhir dari supplier
    // jika harga pokok belum ada atau tidak boleh dilihat pengguna. Mengembalikan null jika keduanya tidak tersedia.
    function HargaBeliAwal($barang, $terakhir, $lihatHargaPokok) {
        if ($lihatHargaPokok && $barang['harga_beli'] !== null) {
            return (float)$barang['harga_beli'];
        }
        return $terakhir === null ? null : (float)$terakhir['harga'] / (float)$terakhir['konversi'];
    }

    // Menyusun satuan yang dapat dibeli; pada mode edit, satuan rincian lama memakai konversi saat transaksi dibuat
    function SatuanBeli($Conn, $barang, $konteks) {
        $daftar = SatuanJual($Conn, $barang);
        foreach ($konteks['asal']['rincian'] ?? [] as $lama) {
            if ((int)$lama['id_barang'] === (int)$barang['id_barang']) {
                $daftar[$lama['satuan']] = (float)$lama['konversi'];
            }
        }
        return $daftar;
    }

    // Mengambil batch yang dapat menerima barang: belum kedaluwarsa pada tanggal transaksi dan tidak bermasalah.
    // Pada mode edit, batch rincian lama tetap dapat dipilih.
    function BatchPembelian($Conn, $id_barang, $konteks) {
        $stmt = $Conn->prepare("SELECT id_barang_bacth, no_batch, expired_date, qty_batch FROM barang_bacth WHERE id_barang = ? AND status IN ('Terdaftar', 'Terjual') AND expired_date > ? ORDER BY expired_date ASC, id_barang_bacth ASC");
        $stmt->bind_param("is", $id_barang, $konteks['tanggal']);
        $stmt->execute();
        $daftar = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), null, 'id_barang_bacth');
        $stmt->close();
        foreach ($konteks['asal']['rincian'] ?? [] as $lama) {
            $id_batch = (int)$lama['id_barang_bacth'];
            if ((int)$lama['id_barang'] === (int)$id_barang && $id_batch > 0 && !isset($daftar[$id_batch])) {
                $daftar += [$id_batch => AmbilBaris($Conn, 'barang_bacth', 'id_barang_bacth', (string)$id_batch)];
            }
        }
        return array_filter($daftar);
    }

    // Memeriksa nomor batch yang sudah terdaftar pada barang yang sama
    function BatchSudahAda($Conn, $id_barang, $no_batch) {
        $stmt = $Conn->prepare("SELECT 1 FROM barang_bacth WHERE id_barang = ? AND no_batch = ? LIMIT 1");
        $stmt->bind_param("is", $id_barang, $no_batch);
        $stmt->execute();
        $ada = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $ada;
    }

    // Menghitung dan memeriksa satu baris; kolom galat berisi alasan jika baris tidak dapat disimpan
    function HitungBarisBeli($Conn, $barang, $baris, $konteks) {
        $galat    = '';
        $konversi = SatuanBeli($Conn, $barang, $konteks)[$baris['satuan']] ?? null;
        $harga    = (int)$baris['harga'];
        $hitung   = null;
        if ($konversi === null) {
            $galat = 'Satuan ' . $baris['satuan'] . ' sudah tidak tersedia.';
        } elseif ($harga * (float)$baris['qty'] > BATAS_ANGKA_BARANG) {
            $galat = 'Subtotal melebihi 13 digit.';
        } else {
            $hitung = HitungRincianBeli($harga, $baris['qty'], $baris['diskon_persen'], (int)$baris['diskon']);
            if ($hitung === null) {
                $galat = 'Diskon melebihi subtotal.';
            }
        }

        // Batch yang dipilih atau batch baru harus masih dapat menerima barang pada tanggal transaksi
        $no_batch = trim((string)$baris['no_batch']);
        if (!empty($baris['id_barang_bacth'])) {
            $batch    = BatchPembelian($Conn, (int)$barang['id_barang'], $konteks)[(int)$baris['id_barang_bacth']] ?? null;
            $no_batch = $batch['no_batch'] ?? '';
            if ($batch === null && $galat === '') {
                $galat = 'Batch yang dipilih sudah kedaluwarsa atau tidak tersedia.';
            }
        } elseif ($no_batch !== '' && $galat === '') {
            if ($baris['expired_date'] <= $konteks['tanggal']) {
                $galat = 'Batch ' . $no_batch . ' sudah kedaluwarsa pada tanggal transaksi.';
            } elseif (BatchSudahAda($Conn, (int)$barang['id_barang'], $no_batch)) {
                $galat = 'Batch ' . $no_batch . ' sudah terdaftar pada barang ini. Pilih batch tersebut dari daftar.';
            }
        }
        $hitung  ??= ['sub_total' => 0, 'diskon_rp' => 0, 'total' => 0];
        $konversi ??= (float)$baris['konversi'];
        return array_merge($baris, [
            'kode_barang' => $barang['kode_barang'],
            'nama_barang' => $barang['nama_barang'],
            'harga'       => $harga,
            'konversi'    => $konversi,
            'nama_batch'  => $no_batch,
            'batch_baru'  => $no_batch !== '' && empty($baris['id_barang_bacth']),
            'harga_beli'  => HargaBeliSatuan($hitung['total'], $baris['qty'], $konversi),
            'galat'       => $galat,
            'peringatan'  => $galat === '' && $hitung['total'] === 0 ? 'Totalnya Rp 0, barang dicatat gratis dan menurunkan harga pokok.' : ''
        ], $hitung);
    }

    // Menghitung seluruh keranjang beserta PPN, lalu memberi peringatan jika harga jual di bawah harga pokok baru
    function HitungKeranjangBeli($Conn, $daftar, $konteks, $lihatHargaPokok = false) {
        $hasil     = [];
        $masuk     = [];
        $batchBaru = [];
        foreach ($daftar as $baris) {
            $barang = AmbilBaris($Conn, 'barang', 'id_barang', (string)$baris['id_barang']);
            if (empty($barang)) {
                continue;
            }
            $baris = HitungBarisBeli($Conn, $barang, $baris, $konteks);
            $id    = (int)$barang['id_barang'];

            // Batch baru yang dipakai beberapa baris harus memiliki tanggal yang sama
            if ($baris['batch_baru'] && $baris['galat'] === '') {
                $kunci   = $id . '|' . mb_strtolower($baris['nama_batch'], 'UTF-8');
                $tanggal = [$baris['expired_date'], $baris['reminder_date']];
                $batchBaru[$kunci] ??= $tanggal;
                if ($batchBaru[$kunci] !== $tanggal) {
                    $baris['galat'] = 'Batch ' . $baris['nama_batch'] . ' pada ' . $barang['nama_barang'] . ' diisi dengan tanggal yang berbeda.';
                }
            }
            $masuk[$id] ??= ['barang' => $barang, 'qty' => 0.0, 'nilai' => 0.0];
            $masuk[$id]['qty']   += round((float)$baris['qty'] * (float)$baris['konversi'], 2);
            $masuk[$id]['nilai'] += $baris['total'];
            $hasil[] = $baris;
        }

        // Harga pokok baru dihitung dari seluruh baris barang yang sama
        $murah = [];
        foreach ($masuk as $id => $data) {
            // Pada mode edit, nilai rincian lama dikeluarkan dulu dari harga pokok
            $lama = ['qty' => 0.0, 'nilai' => 0.0];
            foreach ($konteks['asal']['rincian'] ?? [] as $rincian) {
                if ((int)$rincian['id_barang'] === $id) {
                    $lama['qty']   += round((float)$rincian['qty'] * (float)$rincian['konversi'], 2);
                    $lama['nilai'] += (float)$rincian['total'];
                }
            }
            $pokok = HitungHargaPokok($data['barang']['stok_barang'], $data['barang']['harga_beli'], $lama, ['qty' => $data['qty'], 'nilai' => $data['nilai']]);
            $nama  = array_column(array_filter(HargaPerKategori($Conn, $id), fn($harga) => $harga['harga'] !== null && (float)$harga['harga'] < (float)$pokok), 'kategori_harga');
            if (!empty($nama)) {
                $murah[$id] = 'Harga jual ' . implode(', ', $nama) . ' lebih rendah daripada harga pokok baru' . ($lihatHargaPokok ? ' (' . TampilRupiah($pokok) . ' per ' . $data['barang']['satuan_barang'] . ')' : '') . '.';
            }
        }

        // Rincian lama yang barangnya sudah dihapus tetap ikut dihitung karena tidak dapat dipilih kembali
        foreach ($konteks['asal']['rincian'] ?? [] as $rincian) {
            if (empty($rincian['id_barang'])) {
                $hasil[] = array_merge($rincian, ['id_transaksi_bulk' => 0, 'nama_batch' => '', 'batch_baru' => false, 'galat' => '', 'peringatan' => '']);
            }
        }
        foreach (BagiPpn(array_column($hasil, 'total'), $konteks['ppn']) as $i => $ppn) {
            $hasil[$i]['ppn_rp'] = $ppn;
            if ($hasil[$i]['galat'] === '') {
                $hasil[$i]['peringatan'] = trim($hasil[$i]['peringatan'] . ' ' . ($murah[(int)$hasil[$i]['id_barang']] ?? ''));
            }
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

    // Membaca isian form rincian: harga, qty, satuan, diskon, dan batch
    function AmbilInputRincianBeli($Conn, $barang, $konteks) {
        $harga = BacaRupiah($_POST['harga'] ?? null);
        if ($harga === null) {
            PesanGagal('Harga beli wajib diisi dengan angka, contoh: 25.000. Isi 0 jika barang diterima gratis.');
        }
        $qty = BacaDesimal($_POST['qty'] ?? null);
        if ($qty === null || $qty <= 0) {
            PesanGagal('QTY harus lebih dari 0 dengan maksimal 2 angka desimal.');
        }
        $satuan = is_string($_POST['satuan'] ?? null) ? $_POST['satuan'] : '';
        if (!isset(SatuanBeli($Conn, $barang, $konteks)[$satuan])) {
            PesanGagal('Satuan belum dipilih atau sudah tidak tersedia.');
        }

        // Diskon diisi dalam persen bulat atau rupiah
        $teks   = is_string($_POST['diskon'] ?? null) ? trim($_POST['diskon']) : '';
        $rupiah = ($_POST['jenis_diskon'] ?? '') === 'Rupiah';
        $diskon = $teks === '' ? 0 : BacaRupiah($teks);
        if ($diskon === null || (!$rupiah && $diskon > 100)) {
            PesanGagal($rupiah ? 'Diskon harus berupa angka bulat, contoh: 5.000' : 'Diskon harus berupa angka bulat 0 sampai 100.');
        }
        $hasil = ['harga' => (int)$harga, 'qty' => $qty, 'satuan' => $satuan, 'diskon_persen' => $rupiah ? 0 : (int)$diskon, 'diskon' => $rupiah ? (int)$diskon : 0, 'id_barang_bacth' => null, 'no_batch' => null, 'expired_date' => null, 'reminder_date' => null];

        // Batch bersifat opsional: tanpa batch, batch yang sudah ada, atau batch baru
        $batch = is_string($_POST['id_barang_bacth'] ?? null) ? $_POST['id_barang_bacth'] : '';
        if ($batch !== 'baru') {
            $hasil['id_barang_bacth'] = (int)$batch ?: null;
            return $hasil;
        }
        $hasil['no_batch']      = AmbilTeks('no_batch', 'No batch', 50);
        $hasil['expired_date']  = BacaTanggal($_POST['expired_date'] ?? null);
        $hasil['reminder_date'] = BacaTanggal($_POST['reminder_date'] ?? null);
        if ($hasil['expired_date'] === null || $hasil['reminder_date'] === null) {
            PesanGagal('Tanggal kedaluwarsa dan tanggal peringatan batch wajib diisi dengan benar.');
        }
        if ($hasil['reminder_date'] > $hasil['expired_date']) {
            PesanGagal('Tanggal peringatan batch tidak boleh melewati tanggal kedaluwarsa.');
        }
        return $hasil;
    }

    // Menambah atau mengubah satu baris keranjang, lalu membatalkannya jika tidak dapat disimpan.
    // $scan = true menambah QTY baris terakhir barang yang sama dalam satuan utama, tanpa mengubah harga dan diskonnya.
    function SimpanBarisBeli($Conn, $id_akses, $barang, $pilihan, $konteks, $id_baris = 0, $scan = false) {
        $id_draft = IdDraft($konteks);
        $Conn->begin_transaction();
        $keranjang = array_column(AmbilKeranjang($Conn, $id_akses, $id_draft, true, 'Pembelian'), null, 'id_transaksi_bulk');
        if ($id_baris > 0 && !isset($keranjang[$id_baris])) {
            BatalKeranjang($Conn, 'Rincian tidak ditemukan. Mungkin sudah dihapus atau transaksinya sudah disimpan.');
        }
        if ($scan) {
            foreach ($keranjang as $baris) {
                if ((int)$baris['id_barang'] === (int)$barang['id_barang'] && $baris['satuan'] === $pilihan['satuan']) {
                    $id_baris = (int)$baris['id_transaksi_bulk'];
                }
            }
            if ($id_baris > 0) {
                $pilihan = array_merge(array_intersect_key($keranjang[$id_baris], $pilihan), ['qty' => round((float)$keranjang[$id_baris]['qty'] + $pilihan['qty'], 2)]);
            }
        }
        if ($id_baris === 0 && count($keranjang) >= MAKSIMAL_RINCIAN) {
            BatalKeranjang($Conn, 'Rincian maksimal ' . MAKSIMAL_RINCIAN . ' baris dalam satu transaksi.');
        }
        if ($pilihan['qty'] > BATAS_ANGKA_BARANG) {
            BatalKeranjang($Conn, 'QTY terlalu besar.');
        }
        $hitung = HitungBarisBeli($Conn, $barang, $pilihan + ['konversi' => 1], $konteks);
        if ($hitung['galat'] !== '') {
            BatalKeranjang($Conn, $hitung['galat']);
        }
        $qty      = number_format((float)$pilihan['qty'], 2, '.', '');
        $konversi = number_format($hitung['konversi'], 2, '.', '');
        $isi      = [$barang['id_barang'], $barang['nama_barang'], $pilihan['id_barang_bacth'], $pilihan['no_batch'], $pilihan['expired_date'], $pilihan['reminder_date'], $pilihan['satuan'], $konversi, $qty, $hitung['harga'], (int)$pilihan['diskon_persen'], $hitung['diskon_rp'], $hitung['total']];
        if ($id_baris > 0) {
            $stmt = $Conn->prepare("UPDATE transaksi_bulk SET id_barang = ?, nama_barang = ?, id_barang_bacth = ?, no_batch = ?, expired_date = ?, reminder_date = ?, satuan = ?, konversi = ?, qty = ?, harga = ?, diskon_persen = ?, diskon = ?, subtotal = ? WHERE id_transaksi_bulk = ?");
            $isi[] = $id_baris;
            $stmt->bind_param("isissssssiiiii", ...$isi);
        } else {
            $stmt = $Conn->prepare("INSERT INTO transaksi_bulk (id_barang, nama_barang, id_barang_bacth, no_batch, expired_date, reminder_date, satuan, konversi, qty, harga, diskon_persen, diskon, subtotal, id_akses, id_transaksi, kategori) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pembelian')");
            array_push($isi, $id_akses, $id_draft);
            $stmt->bind_param("isissssssiiiiii", ...$isi);
        }
        $stmt->execute();
        $id_baris = $id_baris > 0 ? $id_baris : $Conn->insert_id;
        $stmt->close();

        // Periksa bersama baris lain yang memakai batch baru yang sama
        foreach (HitungKeranjangBeli($Conn, AmbilKeranjang($Conn, $id_akses, $id_draft, false, 'Pembelian'), $konteks)['baris'] as $baris) {
            if ((int)$baris['id_transaksi_bulk'] === $id_baris && $baris['galat'] !== '') {
                BatalKeranjang($Conn, $baris['galat']);
            }
        }
        $Conn->commit();
    }

    // Menghitung ulang keranjang saat menyimpan; total yang berbeda dari layar harus diperiksa pengguna lebih dulu
    function PeriksaKeranjangBeli($Conn, $isi, $konteks) {
        $keranjang = HitungKeranjangBeli($Conn, $isi, $konteks);
        if (empty($keranjang['baris'])) {
            BatalKeranjang($Conn, 'Belum ada rincian barang. Jika transaksi ini baru saja disimpan, periksa daftar pembelian.');
        }
        if (!empty($keranjang['galat'])) {
            BatalKeranjang($Conn, implode(' ', $keranjang['galat']));
        }
        if ($keranjang['jumlah'] > BATAS_ANGKA_BARANG) {
            BatalKeranjang($Conn, 'Total tagihan melebihi 13 digit.');
        }
        if ((string)$keranjang['jumlah'] !== ($_POST['jumlah_tampil'] ?? null)) {
            BatalKeranjang($Conn, 'Total tagihan berubah menjadi ' . TampilJumlahKas($keranjang['jumlah']) . ' karena rincian baru saja diperbarui. Periksa kembali lalu simpan ulang.');
        }
        return $keranjang;
    }

    // Menentukan pembayaran, kembalian, utang, dan tempo. $kas berisi kas yang sudah dikunci,
    // atau null jika pembayarannya diatur lewat modal Pembayaran. $bayarLama adalah pembayaran yang diganti saat edit.
    function SusunTagihanPembelian($Conn, $jumlah, $input, $konteks, $kas, $bayarLama = null) {
        $tagihan = HitungPembayaran($jumlah, $input['cash']);
        if ($kas !== null && $tagihan['pembayaran'] > 0) {
            if ($input['metode'] === null) {
                BatalKeranjang($Conn, 'Metode pembayaran belum dipilih.');
            }
            // Kecukupan kas tidak diperiksa jika uang yang keluar dari kas yang sama tidak bertambah
            $kembali = $bayarLama !== null && (int)$bayarLama['id_kas'] === $input['id_kas'] ? (int)$bayarLama['nominal'] : 0;
            if ($tagihan['pembayaran'] > $kembali || !isset($kas[$input['id_kas']])) {
                PeriksaKasPembayaran($Conn, $kas, $input['id_kas'], $tagihan['pembayaran'], $kembali);
            }
        }
        $tagihan['tempo']  = $tagihan['selisih'] > 0 ? AmbilInputTempo($konteks['waktu']) : null;
        $tagihan['status'] = $tagihan['selisih'] > 0 ? 'Utang' : 'Lunas';
        return $tagihan;
    }
?>
