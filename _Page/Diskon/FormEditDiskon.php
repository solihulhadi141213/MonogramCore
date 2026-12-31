<?php
    // Validasi izin lalu tampilkan form berisi data diskon saat ini
    $KodeIzin = 'Edit Diskon';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiDiskon.php";
    $DataDiskon = AmbilDataWajib($Conn, 'barang_diskon', 'id_barang_diskon', 'Diskon');
    $DataBarang = AmbilBaris($Conn, 'barang', 'id_barang', (string)$DataDiskon['id_barang']);
    echo '<input type="hidden" name="id_barang_diskon" value="' . (int)$DataDiskon['id_barang_diskon'] . '">';
    include "_FieldDiskon.php";
?>
