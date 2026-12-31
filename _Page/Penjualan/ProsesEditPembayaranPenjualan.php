<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Pembayaran Penjualan';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    [$DataPenjualan, $DataBayar] = AmbilPembayaranWajib($Conn, 'AmbilPenjualan');
    $id_transaksi    = (int)$DataPenjualan['id_transaksi'];
    $AdalahPenjualan = $DataPenjualan['kategori_transaksi'] === 'Penjualan';
    $maksimal        = (int)$DataPenjualan['selisih'] + (int)$DataBayar['nominal'];
    PeriksaPiutangUmum($DataPenjualan, $maksimal - (int)(BacaRupiah($_POST['nominal'] ?? null) ?? $maksimal));
    $input     = AmbilInputPembayaran($Conn, $DataPenjualan, $maksimal) + ['arah' => $AdalahPenjualan ? 'Masuk' : 'Keluar'];
    $namaAkses = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    // Perbarui pembayaran, catatan kas, dan status transaksi dalam satu proses
    try {
        $Conn->begin_transaction();
        $kas     = KunciPenjualan($Conn, $id_transaksi, [$DataBayar['id_kas'], $input['id_kas']]);
        $sebelum = JumlahSetiapKas($Conn, $kas);
        if (!isset($kas[$input['id_kas']])) {
            $Conn->rollback();
            PesanGagal('Kas yang dipilih tidak ditemukan. Muat ulang form dan coba kembali.');
        }
        if (!$AdalahPenjualan) {
            PeriksaKasPembayaran($Conn, $kas, $input['id_kas'], $input['nominal'], (int)$DataBayar['id_kas'] === $input['id_kas'] ? (int)$DataBayar['nominal'] : 0);
        }
        UbahPembayaranOperasional($Conn, $id_transaksi, (int)$DataBayar['id_transaksi_pembayaran'], $input, $SessionIdAkses, $namaAkses);
        PerbaruiStatusPenjualan($Conn, $DataPenjualan, $input['tempo'], $SessionIdAkses, $namaAkses);
        PeriksaKasBerkurang($Conn, $kas, $sebelum);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Edit pembayaran penjualan', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Penjualan', 'Edit Pembayaran Penjualan');
    PesanBerhasil('NotifikasiEditPembayaranPenjualan');
?>
