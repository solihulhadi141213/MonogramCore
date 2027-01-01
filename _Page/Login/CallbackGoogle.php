<?php
    // Menerima jawaban Google, memeriksa identitasnya, lalu membuat sesi login untuk akun dengan email yang sama
    session_start();
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";
    include "../../_Config/SettingGoogle.php";
    header('Cache-Control: no-store');

    // Kembali ke halaman login beserta alasannya
    function TolakLoginGoogle($pesan) {
        $_SESSION['PesanLogin'] = $pesan;
        header('Location: ../../Login.php');
        exit;
    }

    // Pengaman sesi hanya berlaku satu kali dan paling lama 10 menit
    $permintaan = $_SESSION['login_google'] ?? null;
    unset($_SESSION['login_google']);
    $state = is_string($_GET['state'] ?? null) ? $_GET['state'] : '';
    if (empty($permintaan) || !hash_equals($permintaan['state'], $state) || time() - $permintaan['waktu'] > 600) {
        TolakLoginGoogle('Permintaan login dengan Google tidak valid atau sudah kedaluwarsa. Silakan coba kembali.');
    }
    if (isset($_GET['error'])) {
        TolakLoginGoogle($_GET['error'] === 'access_denied' ? 'Login dengan Google dibatalkan.' : 'Google menolak permintaan login. Silakan coba kembali.');
    }
    $kode = is_string($_GET['code'] ?? null) ? $_GET['code'] : '';
    if ($kode === '' || !$google_siap) {
        TolakLoginGoogle('Login dengan Google tidak dapat diproses. Silakan coba kembali.');
    }

    // Tukar kode dengan token identitas langsung ke server Google
    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query([
            'code'          => $kode,
            'client_id'     => $google_client_id,
            'client_secret' => $google_client_secret,
            'redirect_uri'  => $google_redirect_uri,
            'grant_type'    => 'authorization_code',
            'code_verifier' => $permintaan['verifier']
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 20,
        // 16 = CURLSSLOPT_NATIVE_CA: memakai sertifikat sistem operasi, diperlukan pada Windows
        CURLOPT_SSL_OPTIONS    => 16
    ]);
    $isi     = curl_exec($ch);
    $jawaban = json_decode((string)$isi, true);
    if (!is_string($jawaban['id_token'] ?? null)) {
        // Hanya kode kesalahan yang dicatat, tanpa kode login dan client secret
        error_log('Login Google: ' . ($isi === false ? curl_error($ch) : (string)json_encode($jawaban['error'] ?? 'jawaban tidak dikenal')));
        TolakLoginGoogle('Google tidak dapat memverifikasi login anda. Silakan coba kembali atau hubungi administrator.');
    }

    // Token diterima langsung dari Google melalui HTTPS; isinya tetap harus ditujukan untuk aplikasi dan permintaan ini
    $klaim = json_decode((string)base64_decode(strtr(explode('.', $jawaban['id_token'])[1] ?? '', '-_', '+/')), true);
    if (!is_array($klaim)
        || !in_array($klaim['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)
        || ($klaim['aud'] ?? '') !== $google_client_id
        || (int)($klaim['exp'] ?? 0) < time()
        || !is_string($klaim['nonce'] ?? null) || !hash_equals($permintaan['nonce'], $klaim['nonce'])) {
        error_log('Login Google: token identitas tidak valid');
        TolakLoginGoogle('Google tidak dapat memverifikasi login anda. Silakan coba kembali atau hubungi administrator.');
    }
    $email = is_string($klaim['email'] ?? null) ? trim($klaim['email']) : '';
    if ($email === '' || ($klaim['email_verified'] ?? false) !== true) {
        TolakLoginGoogle('Email akun Google anda belum terverifikasi.');
    }

    // Hanya akun yang sudah terdaftar yang dapat masuk. Perbandingan database mengabaikan aksen huruf,
    // sehingga email dicocokkan ulang secara tepat.
    try {
        $stmt = $Conn->prepare("SELECT id_akses, email_akses FROM akses WHERE email_akses = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $cocok = array_values(array_filter($stmt->get_result()->fetch_all(MYSQLI_ASSOC), fn($akun) => strtolower($akun['email_akses']) === strtolower($email)));
        $stmt->close();
        if (count($cocok) !== 1) {
            TolakLoginGoogle('Email ' . $email . ' tidak terdaftar pada aplikasi ini. Silakan hubungi administrator.');
        }
        $berhasil = BuatSesiLogin($Conn, (int)$cocok[0]['id_akses'], ValidasiZonaWaktu($permintaan['zona']), 'Login Dengan Google');
    } catch (Throwable $e) {
        error_log('Login Google: ' . $e->getMessage());
        $berhasil = false;
    }
    if (!$berhasil) {
        TolakLoginGoogle('Terjadi kesalahan pada saat membuat sesi login. Silakan coba kembali.');
    }
    header('Location: ../../index.php');
?>
