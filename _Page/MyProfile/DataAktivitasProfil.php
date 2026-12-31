<?php
    // Data grafik dan daftar periode milik pengguna yang sedang login
    $KodeIzin = null;
    include "../Akses/_ValidasiRequest.php";
    include "../Aktivitas/_FungsiAktivitas.php";
    KirimDataLog($Conn, (int)$SessionIdAkses);
?>
