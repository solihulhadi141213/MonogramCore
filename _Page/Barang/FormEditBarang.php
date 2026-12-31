<?php
    // Validasi izin lalu tampilkan form berisi data barang saat ini
    $KodeIzin = 'Edit Barang';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiBarang.php";
    $DataBarang = AmbilDataWajib($Conn, 'barang', 'id_barang', 'Barang');
    echo '<input type="hidden" name="id_barang" value="' . (int)$DataBarang['id_barang'] . '">';
    include "_FieldBarang.php";
?>
