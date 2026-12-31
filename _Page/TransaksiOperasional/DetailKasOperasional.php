<?php
    // Tampilkan rekening dan jumlah kas yang dipilih pada form transaksi dan form pembayaran
    $KodeIzin = null;
    include "../Akses/_ValidasiRequest.php";
    $IjinKas = array_filter(['Tambah', 'Edit', 'Pembayaran'], fn($jenis) => IjinAksesSaya($Conn, $SessionIdAkses, $jenis . ' Transaksi Operasional') === 'Ada');
    if (empty($IjinKas)) {
        http_response_code(403);
        PesanGagal('Maaf, anda tidak memiliki izin melakukan proses ini.');
    }
    include "_FungsiTransaksiOperasional.php";
    $DataKas      = AmbilDataWajib($Conn, 'kas', 'id_kas', 'Data kas');
    $dikembalikan = 0;

    // Pembayaran yang sedang diedit tidak ikut dihitung jika memakai kas yang sama
    if (!empty($_POST['id_transaksi_pembayaran'])) {
        [, $bayar]    = AmbilPembayaranWajib($Conn);
        $dikembalikan = (int)$bayar['id_kas'] === (int)$DataKas['id_kas'] ? (int)$bayar['nominal'] : 0;
    }

    // Form edit transaksi mengabaikan seluruh pembayaran transaksi tersebut
    $kecuali = empty($_POST['id_transaksi']) ? 0 : (int)AmbilOperasionalWajib($Conn)['id_transaksi'];
    echo DetailKas($Conn, $DataKas, $kecuali, $dikembalikan);
?>