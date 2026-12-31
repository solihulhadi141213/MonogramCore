<?php
    // Validasi izin, token, dan isian sebelum menyimpan retur pembelian
    $KodeIzin  = 'Retur Pembelian';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";
    [$DataPembelian, $rincian, $hitung] = AmbilInputRetur($Conn, 'Pembelian', 'AmbilPembelian');
    $id_pembelian = (int)$DataPembelian['id_transaksi'];
    $waktu = AmbilInputWaktu('datetime_transaksi', 'Tanggal dan jam retur');
    // Form tidak memuat detik; retur pada menit yang sama dianggap bersamaan dengan pembeliannya
    if (substr($waktu, 0, 16) === substr($DataPembelian['datetime_transaksi'], 0, 16)) {
        $waktu = $DataPembelian['datetime_transaksi'];
    }
    if ($waktu < $DataPembelian['datetime_transaksi']) {
        PesanGagal('Tanggal dan jam retur tidak boleh sebelum tanggal pembelian.');
    }
    if ((string)$hitung['jumlah'] !== ($_POST['nilai_tampil'] ?? null)) {
        PesanGagal('Nilai retur berubah menjadi ' . TampilJumlahKas($hitung['jumlah']) . '. Periksa kembali lalu simpan ulang.');
    }
    $keterangan = is_string($_POST['keterangan'] ?? null) ? trim(str_replace("\r\n", "\n", $_POST['keterangan'])) : '';
    if (mb_strlen($keterangan, 'UTF-8') > 255) {
        PesanGagal('Keterangan maksimal 255 karakter.');
    }
    $keterangan = $keterangan === '' ? null : $keterangan;

    // Uang harus diterima penuh; bagian yang memotong utang tidak melalui kas
    $uang   = $hitung['kembali'];
    $metode = $_POST['metode'] ?? '';
    $id_kas = is_string($_POST['id_kas'] ?? null) ? (int)$_POST['id_kas'] : 0;
    if ($uang > 0 && !in_array($metode, DaftarMetode($Conn), true)) {
        PesanGagal('Metode pembayaran belum dipilih.');
    }
    if ($uang > 0 && $id_kas <= 0) {
        PesanGagal('Kas penerima belum dipilih.');
    }
    $namaAkses = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    try {
        $kode = BuatKodeTransaksi($Conn, 'RB');
        $now  = WaktuUtc();
        $Conn->begin_transaction();

        // Penanda versi memuat daftar retur, sehingga pengiriman ganda ditolak setelah retur pertama tersimpan
        $kas = KunciPenjualan($Conn, $id_pembelian, [$uang > 0 ? $id_kas : 0], [$rincian]);
        if ($uang > 0 && !isset($kas[$id_kas])) {
            $Conn->rollback();
            PesanGagal('Kas yang dipilih tidak ditemukan. Muat ulang form dan coba kembali.');
        }

        // Barang keluar dari stok dan batch asalnya; nilainya dikeluarkan dari harga pokok rata-rata sebelum stok berubah
        $baris = array_merge($rincian, $hitung);
        UbahHargaPokok($Conn, [$baris], []);
        TarikStokPembelian($Conn, PerubahanStok([$baris], -1));

        // Simpan transaksi retur; pembelian asal tidak diubah nilainya
        $id_supplier = (int)$DataPembelian['id_supplier'] ?: null;
        $stmt = $Conn->prepare("INSERT INTO transaksi (kode_transaksi, kategori_transaksi, datetime_transaksi, id_supplier, nama_supplier, jumlah, pembayaran, selisih, cash, kembalian, status, keterangan, CreateById, CreateByName, CreateAt) VALUES (?, 'Retur Pembelian', ?, ?, ?, ?, ?, 0, ?, 0, 'Lunas', ?, ?, ?, ?)");
        $stmt->bind_param("ssisiiisiss", $kode, $waktu, $id_supplier, $DataPembelian['nama_supplier'], $hitung['jumlah'], $uang, $uang, $keterangan, $SessionIdAkses, $namaAkses, $now);
        $stmt->execute();
        $id_retur = $Conn->insert_id;
        $stmt->close();
        SimpanRincianPenjualan($Conn, $id_retur, [$baris]);
        SimpanPpn($Conn, $id_retur, AmbilPpn($Conn, $id_pembelian)['persen'], $hitung['ppn_rp']);

        $stmt = $Conn->prepare("INSERT INTO transaksi_retur (id_transaksi_retur, id_transaksi_referensi_retur, id_transaksi_rincian, potong_piutang) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiii", $id_retur, $id_pembelian, $rincian['id_transaksi_rincian'], $hitung['potong']);
        $stmt->execute();
        $stmt->close();

        if ($uang > 0) {
            CatatPembayaranOperasional($Conn, $id_retur, ['waktu' => $waktu, 'metode' => $metode, 'nominal' => $uang, 'id_kas' => $id_kas, 'keterangan' => $keterangan, 'arah' => 'Masuk'], $SessionIdAkses, $namaAkses);
        }
        if ($hitung['potong'] > 0) {
            PerbaruiStatusPenjualan($Conn, $DataPembelian, null, $SessionIdAkses, $namaAkses);
        }
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Retur pembelian', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Pembelian', 'Input Retur Pembelian');
    PesanBerhasil('NotifikasiReturPembelian', $kode);
?>
