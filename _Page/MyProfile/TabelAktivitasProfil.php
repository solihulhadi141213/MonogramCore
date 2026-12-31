<?php
    // Baris log berikutnya milik pengguna yang sedang login
    $KodeIzin = null;
    include "../Akses/_ValidasiRequest.php";
    include "../Aktivitas/_FungsiAktivitas.php";
    KirimTabelLog($Conn, (int)$SessionIdAkses);
?>
