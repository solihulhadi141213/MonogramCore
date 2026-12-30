<?php
    // Validasi izin lalu tampilkan detail fitur
    $KodeIzin = 'Daftar Fitur Akses';
    include "../Akses/_ValidasiRequest.php";
    $DataFitur = AmbilDataWajib($Conn, 'akses_fitur', 'id_akses_fitur', 'Data fitur');
    include "_RingkasanFitur.php";
?>
