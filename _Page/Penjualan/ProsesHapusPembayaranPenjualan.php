<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Pembayaran Penjualan';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    [$DataPenjualan, $DataBayar] = AmbilPembayaranWajib($Conn, 'AmbilPenjualan');
    $id_transaksi = (int)$DataPenjualan['id_transaksi'];
    $sisa         = (int)$DataPenjualan['selisih'] + (int)$DataBayar['nominal'];
    PeriksaPiutangUmum($DataPenjualan, $sisa);
    $tempo     = InputTempoBaru($DataPenjualan, $sisa);
    $namaAkses = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    // Hapus pembayaran beserta catatan kasnya, lalu perbarui status transaksi
    try {
        $Conn->begin_transaction();
        KunciPenjualan($Conn, $id_transaksi, [$DataBayar['id_kas']]);
        HapusPembayaranOperasional($Conn, (int)$DataBayar['id_transaksi_pembayaran']);
        PerbaruiStatusPenjualan($Conn, $DataPenjualan, $tempo, $SessionIdAkses, $namaAkses);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Hapus pembayaran penjualan', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Penjualan', 'Hapus Pembayaran Penjualan');
    PesanBerhasil('NotifikasiHapusPembayaranPenjualan');
?>
