<?php
    // Berkas pendukung: validasi input kredensial Google untuk proses tambah dan edit.
    // Pemanggil mengisi $DataSettingGoogle saat edit agar client secret lama dapat dipertahankan.
    if (!function_exists('AmbilTeks')) {
        http_response_code(404);
        exit;
    }
    $credential_env = AmbilTeks('credential_env', 'Nama pengaturan', 255);
    $client_id      = AmbilTeks('client_id', 'Client ID', 255);
    if (!preg_match('/^[A-Za-z0-9._-]+\.apps\.googleusercontent\.com$/D', $client_id)) {
        PesanGagal('Client ID tidak valid. Client ID Google berakhiran .apps.googleusercontent.com');
    }
    if (!in_array($_POST['status'] ?? null, ['0', '1'], true)) {
        PesanGagal('Status belum dipilih.');
    }
    $status = (int)$_POST['status'];

    // Client secret kosong pada form edit berarti nilai lama dipertahankan
    $SecretInput   = is_string($_POST['client_secret'] ?? null) ? trim($_POST['client_secret']) : '';
    $client_secret = $DataSettingGoogle['client_secret'] ?? '';
    if ($SecretInput === '' && $client_secret === '') {
        PesanGagal('Client Secret tidak boleh kosong.');
    }
    if ($SecretInput !== '') {
        if (!preg_match('/^[\x21-\x7E]{1,255}$/D', $SecretInput)) {
            PesanGagal('Client Secret tidak valid. Gunakan nilai dari Google tanpa spasi, maksimal 255 karakter.');
        }
        $client_secret = EnkripsiPasswordEmail($SecretInput);
        if ($client_secret === false) {
            PesanGagal('Kunci enkripsi belum tersedia. Jalankan php install.php terlebih dahulu.');
        }
    }
?>
