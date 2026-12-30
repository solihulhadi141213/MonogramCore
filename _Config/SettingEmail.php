<?php
    // Inisiasi parameter email gateway
    $email_gateway    = "";
    $password_gateway = "";
    $url_provider     = "";
    $port_gateway     = "";
    $nama_pengirim    = "";
    $url_service      = "";

    // Hanya profil yang aktif yang digunakan untuk pengiriman email
    $stmt = $Conn->prepare("SELECT email_gateway, password_gateway, url_provider, port_gateway, nama_pengirim, url_service FROM setting_email_gateway WHERE status = 1 ORDER BY id_setting_email_gateway DESC LIMIT 1");
    if ($stmt !== false) {
        if ($stmt->execute()) {
            $DataSettingEmail = $stmt->get_result()->fetch_assoc();
            if (!empty($DataSettingEmail)) {
                $email_gateway = $DataSettingEmail['email_gateway'] ?? "";
                $url_provider  = $DataSettingEmail['url_provider'] ?? "";
                $port_gateway  = $DataSettingEmail['port_gateway'] ?? "";
                $nama_pengirim = $DataSettingEmail['nama_pengirim'] ?? "";
                $url_service   = $DataSettingEmail['url_service'] ?? "";

                // Password disimpan terenkripsi dan baru dibuka saat akan digunakan
                $PasswordTerbuka  = DekripsiPasswordEmail($DataSettingEmail['password_gateway'] ?? "");
                $password_gateway = $PasswordTerbuka === false ? "" : $PasswordTerbuka;
            }
        }
        $stmt->close();
    }
?>
