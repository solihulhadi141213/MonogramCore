<?php
    // Data grafik serta daftar periode, user, dan kategori
    $KodeIzin = 'Log Aktivitas';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiAktivitas.php";
    KirimDataLog($Conn);
?>
