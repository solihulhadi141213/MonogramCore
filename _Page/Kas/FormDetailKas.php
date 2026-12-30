<?php
    // Validasi izin lalu tampilkan detail kas beserta nomor rekening lengkap
    $KodeIzin = 'Detail Kas';
    include "../Akses/_ValidasiRequest.php";
    $DataKas = AmbilDataWajib($Conn, 'kas', 'id_kas', 'Data kas');
    $RekeningLengkap = true;
    include "_RingkasanKas.php";
?>
