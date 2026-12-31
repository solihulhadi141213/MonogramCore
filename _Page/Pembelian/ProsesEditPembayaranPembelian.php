<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Pembayaran Pembelian';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";
    [$DataPembelian, $DataBayar] = AmbilPembayaranWajib($Conn, 'AmbilPembelian');
    PeriksaPembayaranPembelian($DataPembelian);
    $id_transaksi = (int)$DataPembelian['id_transaksi'];
    $maksimal     = (int)$DataPembelian['selisih'] + (int)$DataBayar['nominal'];
    $input        = AmbilInputPembayaran($Conn, $DataPembelian, $maksimal) + ['arah' => 'Keluar'];
    $namaAkses    = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    // Perbarui pembayaran, catatan kas, dan status transaksi dalam satu proses
    try {
        $Conn->begin_transaction();
        $kas = KunciPenjualan($Conn, $id_transaksi, [$DataBayar['id_kas'], $input['id_kas']]);
        // Kecukupan kas tidak diperiksa jika uang yang keluar dari kas yang sama tidak bertambah
        $kembali = (int)$DataBayar['id_kas'] === $input['id_kas'] ? (int)$DataBayar['nominal'] : 0;
        if ($input['nominal'] > $kembali || !isset($kas[$input['id_kas']])) {
            PeriksaKasPembayaran($Conn, $kas, $input['id_kas'], $input['nominal'], $kembali);
        }
        UbahPembayaranOperasional($Conn, $id_transaksi, (int)$DataBayar['id_transaksi_pembayaran'], $input, $SessionIdAkses, $namaAkses);
        PerbaruiStatusPenjualan($Conn, $DataPembelian, $input['tempo'], $SessionIdAkses, $namaAkses);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Edit pembayaran pembelian', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Pembelian', 'Edit Pembayaran Pembelian');
    PesanBerhasil('NotifikasiEditPembayaranPembelian');
?>
