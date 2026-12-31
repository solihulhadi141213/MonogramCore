<?php
    // Validasi izin dan token, lalu export log ke Excel atau CSV
    $KodeIzin   = 'Log Aktivitas';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiAktivitas.php";
    include "../Barang/_FungsiExcel.php";
    KirimExportLog($Conn);
?>
