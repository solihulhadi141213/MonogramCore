<?php
    // Validasi sesi, izin uji, dan token CSRF, lalu muat profil yang aktif.
    $KodeIzin  = 'Uji Email Gateway';
    $WajibCsrf = true;
    include "_ValidasiRequest.php";
    include "../../_Config/SettingEmail.php";

    // Validasi tujuan dan isi pesan.
    $nama_tujuan  = trim((string)($_POST['nama_tujuan'] ?? ''));
    $email_tujuan = trim((string)($_POST['email_tujuan'] ?? ''));
    $subjek       = trim((string)($_POST['subjek'] ?? ''));
    $pesan        = trim((string)($_POST['pesan'] ?? ''));
    if ($email_gateway === '') {
        $Hasil = 'Belum ada profil email gateway yang aktif.';
    } elseif ($password_gateway === '') {
        $Hasil = 'Password email tidak dapat dibuka. Periksa kunci enkripsi pada .env atau isi ulang password.';
    } elseif (!filter_var($email_tujuan, FILTER_VALIDATE_EMAIL)) {
        $Hasil = 'Format email tujuan tidak valid.';
    } else {
        // Isi pesan dikirim sebagai teks agar tag HTML dari pengguna tidak dijalankan
        $IsiPesan = nl2br(htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'));
        $Hasil = SendEmail($nama_tujuan, $email_tujuan, $subjek, $IsiPesan, $email_gateway, $password_gateway, $url_provider, $nama_pengirim, $port_gateway, $url_service);
    }

    // Catat log dan tampilkan hasil pengujian.
    if ($Hasil === 'Success') {
        addLog($Conn, $SessionIdAkses, $now, "Setting Email", "Uji Kirim Email");
        echo '<div class="alert alert-success mb-0"><small>Email uji berhasil dikirim. Periksa kotak masuk email tujuan.</small></div>';
    } else {
        echo '<div class="alert alert-danger mb-0"><small>' . htmlspecialchars($Hasil, ENT_QUOTES, 'UTF-8') . '</small></div>';
    }
?>
