<?php
    // Validasi izin lalu tampilkan form berisi data fitur saat ini
    $KodeIzin = 'Update Fitur Akses';
    include "../Akses/_ValidasiRequest.php";
    $DataFitur = AmbilDataWajib($Conn, 'akses_fitur', 'id_akses_fitur', 'Data fitur');
    echo '<input type="hidden" name="id_akses_fitur" value="' . (int)$DataFitur['id_akses_fitur'] . '">';
    include "_FieldFitur.php";
?>
