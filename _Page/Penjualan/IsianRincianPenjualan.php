<?php
    // Tampilkan harga, satuan, batch, dan diskon setelah barang dipilih pada form rincian
    $KodeIzin = 'Tambah Penjualan';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjang.php";
    $DataBarang = AmbilDataWajib($Conn, 'barang', 'id_barang', 'Barang');
    $Konteks    = AmbilKonteksPenjualan($Conn);
    $BarisLama  = null;
    include "_IsianRincianPenjualan.php";
?>
