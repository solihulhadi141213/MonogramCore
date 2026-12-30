<?php
    // Validasi izin lalu tampilkan form berisi data level saat ini
    $KodeIzin = 'Update Entitas Akses';
    include "../Akses/_ValidasiRequest.php";
    $DataEntitas = AmbilDataWajib($Conn, 'akses_entitas', 'uuid_akses_entitas', 'Data level akses');
    echo '<input type="hidden" name="uuid_akses_entitas" value="' . Esc($DataEntitas['uuid_akses_entitas']) . '">';
    include "_FieldEntitas.php";
?>
