<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Pembayaran Penjualan';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    $DataPenjualan   = AmbilPenjualanWajib($Conn);
    $id_transaksi    = (int)$DataPenjualan['id_transaksi'];
    $AdalahPenjualan = $DataPenjualan['kategori_transaksi'] === 'Penjualan';
    if ($DataPenjualan['status'] === 'Lunas') {
        PesanGagal('Transaksi ini sudah lunas.');
    }
    $input     = AmbilInputPembayaran($Conn, $DataPenjualan, (int)$DataPenjualan['selisih']) + ['arah' => $AdalahPenjualan ? 'Masuk' : 'Keluar'];
    $namaAkses = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    // Simpan pembayaran dan catatan kas, lalu perbarui status transaksi dalam satu proses
    try {
        $Conn->begin_transaction();
        $kas = KunciPenjualan($Conn, $id_transaksi, [$input['id_kas']]);
        if (!isset($kas[$input['id_kas']])) {
            $Conn->rollback();
            PesanGagal('Kas yang dipilih tidak ditemukan. Muat ulang form dan coba kembali.');
        }
        // Uang keluar untuk retur tidak boleh melebihi jumlah kas
        if (!$AdalahPenjualan) {
            PeriksaKasPembayaran($Conn, $kas, $input['id_kas'], $input['nominal']);
        }
        CatatPembayaranOperasional($Conn, $id_transaksi, $input, $SessionIdAkses, $namaAkses);
        PerbaruiStatusPenjualan($Conn, $DataPenjualan, $input['tempo'], $SessionIdAkses, $namaAkses);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Tambah pembayaran penjualan', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Penjualan', 'Tambah Pembayaran Penjualan');
    PesanBerhasil('NotifikasiTambahPembayaranPenjualan');
?>
