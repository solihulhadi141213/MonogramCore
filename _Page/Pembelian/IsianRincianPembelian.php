<?php
    // Tampilkan harga, satuan, diskon, dan batch setelah barang dipilih pada form rincian
    $KodeIzin = empty($_POST['id_transaksi']) ? 'Tambah Pembelian' : 'Edit Pembelian';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjangPembelian.php";
    $DataBarang = AmbilDataWajib($Conn, 'barang', 'id_barang', 'Barang');
    $Konteks    = AmbilKonteksPembelian($Conn);
    $BarisLama  = null;
    include "_IsianRincianPembelian.php";
?>
