<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Pembayaran Transaksi Operasional';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    [$DataTransaksi, $DataBayar] = AmbilPembayaranWajib($Conn);
    $id_transaksi  = (int)$DataTransaksi['id_transaksi'];
    $id_pembayaran = (int)$DataBayar['id_transaksi_pembayaran'];
    $input         = AmbilInputPembayaran($Conn, $DataTransaksi, (int)$DataTransaksi['selisih'] + (int)$DataBayar['nominal']);
    $namaAkses     = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    // Perbarui pembayaran, catatan kas, dan status transaksi dalam satu proses
    try {
        $Conn->begin_transaction();
        $kas = KunciOperasional($Conn, $id_transaksi, [$DataBayar['id_kas'], $input['id_kas']]);
        PeriksaKasPembayaran($Conn, $kas, $input['id_kas'], $input['nominal'], (int)$DataBayar['id_kas'] === $input['id_kas'] ? (int)$DataBayar['nominal'] : 0);
        UbahPembayaranOperasional($Conn, $id_transaksi, $id_pembayaran, $input, $SessionIdAkses, $namaAkses);
        PerbaruiStatusOperasional($Conn, $DataTransaksi, $input['tempo'], $SessionIdAkses, $namaAkses);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Edit pembayaran operasional', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Transaksi Operasional', 'Edit Pembayaran Operasional');
    PesanBerhasil('NotifikasiEditPembayaranOperasional');
?>
