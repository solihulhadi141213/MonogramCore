<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Pembayaran Pembelian';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";
    [$DataPembelian, $DataBayar] = AmbilPembayaranWajib($Conn, 'AmbilPembelian');
    PeriksaPembayaranPembelian($DataPembelian);
    $id_transaksi = (int)$DataPembelian['id_transaksi'];
    $sisa         = (int)$DataPembelian['selisih'] + (int)$DataBayar['nominal'];
    $tempo     = InputTempoBaru($DataPembelian, $sisa);
    $namaAkses = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    // Hapus pembayaran beserta catatan kasnya, lalu perbarui status transaksi
    try {
        $Conn->begin_transaction();
        KunciPenjualan($Conn, $id_transaksi, [$DataBayar['id_kas']]);
        HapusPembayaranOperasional($Conn, (int)$DataBayar['id_transaksi_pembayaran']);
        PerbaruiStatusPenjualan($Conn, $DataPembelian, $tempo, $SessionIdAkses, $namaAkses);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Hapus pembayaran pembelian', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Pembelian', 'Hapus Pembayaran Pembelian');
    PesanBerhasil('NotifikasiHapusPembayaranPembelian');
?>
