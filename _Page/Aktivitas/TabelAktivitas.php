<?php
    // Baris log berikutnya untuk modal tabel
    $KodeIzin = 'Log Aktivitas';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiAktivitas.php";
    KirimTabelLog($Conn);
?>
