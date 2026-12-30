<?php
    // Validasi izin lalu tampilkan form berisi data kas saat ini
    $KodeIzin = 'Edit Kas';
    include "../Akses/_ValidasiRequest.php";
    $DataKas = AmbilDataWajib($Conn, 'kas', 'id_kas', 'Data kas');
    echo '<input type="hidden" name="id_kas" value="' . (int)$DataKas['id_kas'] . '">';
    include "_FieldKas.php";
?>
