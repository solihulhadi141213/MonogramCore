<?php
    // Validasi izin lalu tampilkan detail diskon beserta harga setelah diskon
    $KodeIzin = 'Detail Diskon';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiDiskon.php";
    $DataDiskon = AmbilDataWajib($Conn, 'barang_diskon', 'id_barang_diskon', 'Diskon');
    $DataBarang = AmbilBaris($Conn, 'barang', 'id_barang', (string)$DataDiskon['id_barang']);
    include "_RingkasanDiskon.php";
    TampilHargaDiskon($Conn, (int)$DataDiskon['id_barang'], (int)$DataDiskon['diskon']);
?>
