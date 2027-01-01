<?php
    // Validasi izin lalu tampilkan form berisi data kredensial Google saat ini
    $KodeIzin = 'Edit Kredensial Google';
    include "../Akses/_ValidasiRequest.php";
    $DataSettingGoogle = AmbilDataWajib($Conn, 'setting_google', 'id_setting_google', 'Kredensial Google');
    echo '<input type="hidden" name="id_setting_google" value="' . (int)$DataSettingGoogle['id_setting_google'] . '">';
    include "_FieldSettingGoogle.php";
?>
