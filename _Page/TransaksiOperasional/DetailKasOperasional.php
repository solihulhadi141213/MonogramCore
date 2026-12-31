<?php
    // Tampilkan rekening dan jumlah kas yang dipilih pada form transaksi operasional
    $KodeIzin = null;
    include "../Akses/_ValidasiRequest.php";
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Tambah Transaksi Operasional') !== 'Ada' && IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Transaksi Operasional') !== 'Ada') {
        http_response_code(403);
        PesanGagal('Maaf, anda tidak memiliki izin melakukan proses ini.');
    }
    include "_FungsiTransaksiOperasional.php";
    echo DetailKas($Conn, AmbilDataWajib($Conn, 'kas', 'id_kas', 'Data kas'));
?>
