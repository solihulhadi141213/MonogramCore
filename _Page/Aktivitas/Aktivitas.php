<?php
    $IjinAksesSaya = IjinAksesSaya($Conn, $SessionIdAkses, 'Log Aktivitas');
    if ($IjinAksesSaya !== "Ada") {
        include "_Page/Error/NoAccess.php";
    } else {
        $Sub = $_GET['Sub'] ?? "";
        if ($Sub === "APIs") {
            include "_Page/Aktivitas/AktivitasApis.php";
        } elseif ($Sub === "Email") {
            include "_Page/Aktivitas/AktivitasEmail.php";
        } else {
            include "_Page/Aktivitas/AktivitasUmum.php";
        }
    }
?>
