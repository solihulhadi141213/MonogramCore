<?php
    // Berkas pendukung: memvalidasi isian form tambah dan edit profil email gateway.
    if (!isset($KodeIzin)) {
        http_response_code(404);
        exit;
    }
    $email_gateway    = trim((string)($_POST['email_gateway'] ?? ''));
    $nama_pengirim    = trim((string)($_POST['nama_pengirim'] ?? ''));
    $url_provider     = trim((string)($_POST['url_provider'] ?? ''));
    $port_gateway     = trim((string)($_POST['port_gateway'] ?? ''));
    $url_service      = trim((string)($_POST['url_service'] ?? ''));
    $PasswordInput    = (string)($_POST['password_gateway'] ?? '');
    $status           = ($_POST['status'] ?? '0') === '1' ? 1 : 0;

    // Tanpa izin password, server tujuan mengikuti data lama agar password tidak dapat dialihkan ke server lain
    if (!empty($DataEmail) && !$IjinKelolaPassword) {
        $url_provider  = (string)$DataEmail['url_provider'];
        $port_gateway  = (string)$DataEmail['port_gateway'];
        $url_service   = (string)$DataEmail['url_service'];
        $PasswordInput = '';
    }

    // Password hanya boleh dikirim melalui HTTPS, kecuali layanan berada di server yang sama
    $SkemaService = strtolower((string)parse_url($url_service, PHP_URL_SCHEME));
    $HostService  = strtolower((string)parse_url($url_service, PHP_URL_HOST));
    $ServiceAman  = $SkemaService === 'https' || ($SkemaService === 'http' && in_array($HostService, ['localhost', '127.0.0.1'], true));

    // Periksa isian secara berurutan dan simpan pesan kesalahan pertama
    $PesanValidasi = '';
    if (!filter_var($email_gateway, FILTER_VALIDATE_EMAIL) || strlen($email_gateway) > 255) {
        $PesanValidasi = 'Format email tidak valid.';
    } elseif ($nama_pengirim === '' || mb_strlen($nama_pengirim) > 255 || preg_match('/[\r\n]/', $nama_pengirim)) {
        $PesanValidasi = 'Nama pengirim wajib diisi dan maksimal 255 karakter.';
    } elseif (!filter_var($url_provider, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || strlen($url_provider) > 255) {
        $PesanValidasi = 'URL provider tidak valid. Contoh: smtp.domain.com';
    } elseif (!ctype_digit($port_gateway) || (int)$port_gateway < 1 || (int)$port_gateway > 65535) {
        $PesanValidasi = 'Port harus berupa angka 1 sampai 65535.';
    } elseif (!filter_var($url_service, FILTER_VALIDATE_URL) || !$ServiceAman || strlen($url_service) > 255) {
        $PesanValidasi = 'URL service harus berupa alamat https yang valid.';
    } elseif (empty($DataEmail) && $PasswordInput === '') {
        $PesanValidasi = 'Password email tidak boleh kosong.';
    }

    // Password kosong pada form edit berarti password lama dipertahankan
    $password_gateway = $DataEmail['password_gateway'] ?? '';
    if ($PesanValidasi === '' && $PasswordInput !== '') {
        $password_gateway = EnkripsiPasswordEmail($PasswordInput);
        if ($password_gateway === false) {
            $PesanValidasi = 'Kunci enkripsi email belum tersedia. Jalankan php install.php terlebih dahulu.';
        }
    }
    if ($PesanValidasi !== '') {
        echo '<div class="alert alert-danger mb-0"><small>' . $PesanValidasi . '</small></div>';
        exit;
    }
?>
