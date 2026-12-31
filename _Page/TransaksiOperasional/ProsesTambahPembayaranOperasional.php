<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Pembayaran Transaksi Operasional';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    $DataTransaksi = AmbilOperasionalWajib($Conn);
    $id_transaksi  = (int)$DataTransaksi['id_transaksi'];
    if ($DataTransaksi['status'] !== 'Utang') {
        PesanGagal('Transaksi ini sudah lunas.');
    }
    $input     = AmbilInputPembayaran($Conn, $DataTransaksi, (int)$DataTransaksi['selisih']);
    $namaAkses = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    // Simpan pembayaran dan uang keluar, lalu perbarui status transaksi dalam satu proses
    try {
        $Conn->begin_transaction();
        $kas = KunciOperasional($Conn, $id_transaksi, [$input['id_kas']]);
        PeriksaKasPembayaran($Conn, $kas, $input['id_kas'], $input['nominal']);
        CatatPembayaranOperasional($Conn, $id_transaksi, $input, $SessionIdAkses, $namaAkses);
        PerbaruiStatusOperasional($Conn, $DataTransaksi, $input['tempo'], $SessionIdAkses, $namaAkses);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Tambah pembayaran operasional', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Transaksi Operasional', 'Tambah Pembayaran Operasional');
    PesanBerhasil('NotifikasiTambahPembayaranOperasional');
?>
