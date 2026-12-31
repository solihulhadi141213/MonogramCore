<?php
    // Validasi izin lalu tampilkan form berisi data kode batch saat ini
    $KodeIzin = 'Edit Kode Batch';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiKodeBatch.php";
    $DataBatch  = AmbilDataWajib($Conn, 'barang_bacth', 'id_barang_bacth', 'Kode batch');
    $DataBarang = AmbilBaris($Conn, 'barang', 'id_barang', (string)$DataBatch['id_barang']);
    echo '<input type="hidden" name="id_barang_bacth" value="' . (int)$DataBatch['id_barang_bacth'] . '">';
    include "_FieldKodeBatch.php";
?>
