<?php
    // Validasi izin lalu tampilkan detail dokumentasi
    $KodeIzin = 'Dokumentasi Sistem';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiDokumentasi.php";
    $DataDokumentasi = AmbilDokumentasiWajib($_POST['id'] ?? '');
    include "_RingkasanDokumentasi.php";
?>
