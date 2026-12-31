<?php
    // Validasi izin, token, dan isian sebelum menyimpan retur penjualan
    $KodeIzin  = 'Retur Penjualan';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    [$DataPenjualan, $rincian, $hitung] = AmbilInputRetur($Conn);
    $id_penjualan = (int)$DataPenjualan['id_transaksi'];
    $kondisi      = $_POST['kondisi_barang'] ?? '';
    if (!in_array($kondisi, ['Layak Jual', 'Rusak'], true)) {
        PesanGagal('Kondisi barang belum dipilih.');
    }
    $waktu = AmbilInputWaktu('datetime_transaksi', 'Tanggal dan jam retur');
    // Form tidak memuat detik; retur pada menit yang sama dianggap bersamaan dengan penjualannya
    if (substr($waktu, 0, 16) === substr($DataPenjualan['datetime_transaksi'], 0, 16)) {
        $waktu = $DataPenjualan['datetime_transaksi'];
    }
    if ($waktu < $DataPenjualan['datetime_transaksi']) {
        PesanGagal('Tanggal dan jam retur tidak boleh sebelum tanggal penjualan.');
    }
    if ((string)$hitung['jumlah'] !== ($_POST['nilai_tampil'] ?? null)) {
        PesanGagal('Nilai retur berubah menjadi ' . TampilJumlahKas($hitung['jumlah']) . '. Periksa kembali lalu simpan ulang.');
    }
    $keterangan = is_string($_POST['keterangan'] ?? null) ? trim(str_replace("\r\n", "\n", $_POST['keterangan'])) : '';
    if (mb_strlen($keterangan, 'UTF-8') > 255) {
        PesanGagal('Keterangan maksimal 255 karakter.');
    }
    $keterangan = $keterangan === '' ? null : $keterangan;

    // Uang boleh dikembalikan sebagian; kekurangannya menjadi utang dengan tanggal tempo
    $uang = trim(is_string($_POST['uang'] ?? null) ? $_POST['uang'] : '') === '' ? 0.0 : BacaRupiah($_POST['uang']);
    if ($uang === null) {
        PesanGagal('Nominal dikembalikan harus berupa angka bulat dan maksimal 13 digit.');
    }
    $uang = (int)$uang;
    if ($uang > $hitung['kembali']) {
        PesanGagal('Nominal dikembalikan tidak boleh melebihi ' . TampilJumlahKas($hitung['kembali']) . '.');
    }
    $metode = $_POST['metode'] ?? '';
    $id_kas = is_string($_POST['id_kas'] ?? null) ? (int)$_POST['id_kas'] : 0;
    if ($uang > 0 && !in_array($metode, DaftarMetode($Conn), true)) {
        PesanGagal('Metode pembayaran belum dipilih.');
    }
    if ($uang > 0 && $id_kas <= 0) {
        PesanGagal('Sumber kas belum dipilih.');
    }
    $selisih   = $hitung['kembali'] - $uang;
    $tempo     = $selisih > 0 ? AmbilInputTempo($waktu) : null;
    $status    = $selisih > 0 ? 'Utang' : 'Lunas';
    $namaAkses = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    try {
        $kode = BuatKodeTransaksi($Conn, 'RJ');
        $now  = WaktuUtc();
        $Conn->begin_transaction();

        // Penanda versi memuat daftar retur, sehingga pengiriman ganda ditolak setelah retur pertama tersimpan
        $kas = KunciPenjualan($Conn, $id_penjualan, [$uang > 0 ? $id_kas : 0], [$rincian]);
        if ($uang > 0) {
            PeriksaKasPembayaran($Conn, $kas, $id_kas, $uang);
        }

        // Simpan transaksi retur; penjualan asal tidak diubah nilainya
        $id_anggota = (int)$DataPenjualan['id_anggota'] ?: null;
        $stmt = $Conn->prepare("INSERT INTO transaksi (kode_transaksi, kategori_transaksi, datetime_transaksi, id_anggota, nama_anggota, jumlah, pembayaran, selisih, cash, kembalian, status, keterangan, CreateById, CreateByName, CreateAt) VALUES (?, 'Retur Penjualan', ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssisiiiississ", $kode, $waktu, $id_anggota, $DataPenjualan['nama_anggota'], $hitung['jumlah'], $uang, $selisih, $uang, $status, $keterangan, $SessionIdAkses, $namaAkses, $now);
        $stmt->execute();
        $id_retur = $Conn->insert_id;
        $stmt->close();
        SimpanRincianPenjualan($Conn, $id_retur, [array_merge($rincian, $hitung)]);
        SimpanPpn($Conn, $id_retur, AmbilPpn($Conn, $id_penjualan)['persen'], $hitung['ppn_rp']);

        $stmt = $Conn->prepare("INSERT INTO transaksi_retur (id_transaksi_retur, id_transaksi_referensi_retur, id_transaksi_rincian, potong_piutang, kondisi_barang) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiiis", $id_retur, $id_penjualan, $rincian['id_transaksi_rincian'], $hitung['potong'], $kondisi);
        $stmt->execute();
        $stmt->close();

        // Barang rusak hanya dicatat dan tidak menambah stok
        $gagal = $kondisi === 'Layak Jual' ? UbahStok($Conn, PerubahanStok([array_merge($rincian, $hitung)], 1)) : [];
        if (!empty($gagal)) {
            $Conn->rollback();
            PesanGagal(implode(' ', $gagal));
        }
        if ($uang > 0) {
            CatatPembayaranOperasional($Conn, $id_retur, ['waktu' => $waktu, 'metode' => $metode, 'nominal' => $uang, 'id_kas' => $id_kas, 'keterangan' => $keterangan, 'arah' => 'Keluar'], $SessionIdAkses, $namaAkses);
        }
        if ($tempo !== null) {
            SimpanTempoOperasional($Conn, $id_retur, $tempo);
        }
        if ($hitung['potong'] > 0) {
            PerbaruiStatusPenjualan($Conn, $DataPenjualan, null, $SessionIdAkses, $namaAkses);
        }
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Retur penjualan', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Penjualan', 'Input Retur Penjualan');
    PesanBerhasil('NotifikasiReturPenjualan', $kode);
?>
