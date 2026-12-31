<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Pembayaran Pembelian';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";
    $DataPembelian = AmbilPembelianDibayar($Conn);
    $id_transaksi  = (int)$DataPembelian['id_transaksi'];
    if ($DataPembelian['status'] === 'Lunas') {
        PesanGagal('Transaksi ini sudah lunas.');
    }
    $input     = AmbilInputPembayaran($Conn, $DataPembelian, (int)$DataPembelian['selisih']) + ['arah' => 'Keluar'];
    $namaAkses = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    // Simpan pembayaran dan catatan kas, lalu perbarui status transaksi dalam satu proses
    try {
        $Conn->begin_transaction();
        $kas = KunciPenjualan($Conn, $id_transaksi, [$input['id_kas']]);
        PeriksaKasPembayaran($Conn, $kas, $input['id_kas'], $input['nominal']);
        CatatPembayaranOperasional($Conn, $id_transaksi, $input, $SessionIdAkses, $namaAkses);
        PerbaruiStatusPenjualan($Conn, $DataPembelian, $input['tempo'], $SessionIdAkses, $namaAkses);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Tambah pembayaran pembelian', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Pembelian', 'Tambah Pembayaran Pembelian');
    PesanBerhasil('NotifikasiTambahPembayaranPembelian');
?>
