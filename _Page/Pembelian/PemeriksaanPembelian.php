<?php
    // Memeriksa kecocokan data pembelian, retur, kas, dan stok; hanya membaca dan tidak mengubah data
    $KodeIzin = 'Detail Pembelian';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";
    $KategoriAsal = 'Pembelian';
    include "../Penjualan/_PemeriksaanTransaksi.php";
?>
