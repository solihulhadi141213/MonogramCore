<?php
    // Hitung nilai retur dari QTY yang diisi; kegagalan validasi dikirim sebagai HTML
    $KodeIzin = 'Retur Pembelian';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";
    [, , $hitung] = AmbilInputRetur($Conn, 'Pembelian', 'AmbilPembelian');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['jumlah' => $hitung['jumlah'], 'ppn' => $hitung['ppn_rp'], 'potong' => $hitung['potong'], 'kembali' => $hitung['kembali']]);
?>
