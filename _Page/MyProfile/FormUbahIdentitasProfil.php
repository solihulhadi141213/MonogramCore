<?php
    // Validasi sesi lalu tampilkan form identitas milik pengguna yang sedang login
    $KodeIzin = null;
    include "../Akses/_ValidasiRequest.php";
    FieldIdentitasAkun('Profil', AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses));
?>
