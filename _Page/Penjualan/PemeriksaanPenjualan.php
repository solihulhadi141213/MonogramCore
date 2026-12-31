<?php
    // Memeriksa kecocokan data penjualan, retur, kas, dan stok; hanya membaca dan tidak mengubah data
    $KodeIzin = 'Detail Penjualan';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    $KategoriAsal = 'Penjualan';
    include "_PemeriksaanTransaksi.php";
?>
