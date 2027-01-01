<?php
    // Berkas pendukung: menentukan laporan dari request, lalu memeriksa sesi, izin, dan token CSRF
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include "_FungsiLaporan.php";
    $Laporan = AmbilLaporan($_POST['laporan'] ?? null);

    // Laporan yang tidak dikenal ditolak setelah sesi diperiksa
    $KodeIzin = $Laporan['izin'] ?? null;
    include "../Akses/_ValidasiRequest.php";
    if ($Laporan === null) {
        PesanGagal('Laporan tidak ditemukan.');
    }

    // Terapkan pilihan tambahan milik laporan, misalnya kas
    if (isset($Laporan['saring'])) {
        $Laporan = $Laporan['saring']($Conn, $Laporan);
    }
?>
