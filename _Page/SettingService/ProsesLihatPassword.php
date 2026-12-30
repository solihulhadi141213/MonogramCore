<?php
    // Hanya pengguna dengan izin khusus yang dapat membuka password email.
    $KodeIzin  = 'Kelola Password Email Gateway';
    $WajibCsrf = true;
    $WajibData = true;
    include "_ValidasiRequest.php";
    header('Cache-Control: no-store');

    // Dekripsi password dan catat akses pada log.
    $PasswordTerbuka = DekripsiPasswordEmail($DataEmail['password_gateway'] ?? '');
    if ($PasswordTerbuka === false) {
        echo '<small class="text-danger">Password tidak dapat dibuka. Periksa kunci enkripsi pada .env.</small>';
        exit;
    }
    addLog($Conn, $SessionIdAkses, $now, "Setting Email", "Lihat Password Email Gateway");
    echo htmlspecialchars($PasswordTerbuka, ENT_QUOTES, 'UTF-8');
?>
