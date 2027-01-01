<?php
    // Parameter login dengan Google dari kredensial yang aktif.
    // Dimuat setelah Connection.php, GlobalFunction.php, dan SettingGeneral.php.
    $google_client_id     = '';
    $google_client_secret = '';

    // Google hanya menerima alamat callback lengkap yang sudah didaftarkan, sehingga Base URL wajib terisi
    $google_base_url     = rtrim(trim((string)$base_url), '/');
    $google_redirect_uri = preg_match('/^https?:\/\//i', $google_base_url) && filter_var($google_base_url, FILTER_VALIDATE_URL) !== false
        ? $google_base_url . '/_Page/Login/CallbackGoogle.php' : '';

    // Kegagalan membaca kredensial tidak boleh menghalangi login dengan password
    try {
        $DataSettingGoogle = $Conn->query("SELECT client_id, client_secret FROM setting_google WHERE status = 1 ORDER BY id_setting_google DESC LIMIT 1")->fetch_assoc();
        $SecretTerbuka     = empty($DataSettingGoogle) ? false : DekripsiPasswordEmail($DataSettingGoogle['client_secret']);
        if ($SecretTerbuka !== false) {
            $google_client_id     = $DataSettingGoogle['client_id'];
            $google_client_secret = $SecretTerbuka;
        }
    } catch (Throwable $e) {
        error_log('Kredensial Google: ' . $e->getMessage());
    }

    // Login dengan Google hanya tersedia jika seluruh parameternya lengkap
    $google_siap = $google_client_id !== '' && $google_client_secret !== '' && $google_redirect_uri !== '';
?>
