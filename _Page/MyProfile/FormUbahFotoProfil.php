<?php
    // Validasi sesi lalu tampilkan foto saat ini dan dropzone foto baru
    $KodeIzin = null;
    include "../Akses/_ValidasiRequest.php";
    $DataAkses = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses);
    TampilFotoAkun($DataAkses['image_akses']);
    FieldFotoAkun('FotoProfil', true);
?>
