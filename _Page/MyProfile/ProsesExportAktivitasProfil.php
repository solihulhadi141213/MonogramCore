<?php
    // Validasi token, lalu export log milik pengguna yang sedang login
    $KodeIzin   = null;
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Aktivitas/_FungsiAktivitas.php";
    include "../Barang/_FungsiExcel.php";
    KirimExportLog($Conn, (int)$SessionIdAkses);
?>
