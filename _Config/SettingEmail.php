<?php
    // Inisiasi setting email gateway
    $id_setting_email_gateway = 1;
    $email_gateway    = "";
    $password_gateway = "";
    $url_provider     = "";
    $port_gateway     = "";
    $nama_pengirim    = "";
    $url_service      = "";

    // Persiapkan query dengan prepared statement
    $stmt = $Conn->prepare("SELECT email_gateway, password_gateway, url_provider, port_gateway, nama_pengirim, url_service FROM setting_email_gateway WHERE id_setting_email_gateway = ? LIMIT 1");
    if ($stmt !== false) {
        $stmt->bind_param("i", $id_setting_email_gateway);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            $DataPaymentsetting = $result->fetch_assoc();
            if (!empty($DataPaymentsetting)) {
                $email_gateway    = $DataPaymentsetting['email_gateway'] ?? "";
                $password_gateway = $DataPaymentsetting['password_gateway'] ?? "";
                $url_provider     = $DataPaymentsetting['url_provider'] ?? "";
                $port_gateway     = $DataPaymentsetting['port_gateway'] ?? "";
                $nama_pengirim    = $DataPaymentsetting['nama_pengirim'] ?? "";
                $url_service      = $DataPaymentsetting['url_service'] ?? "";
            }
        }
        $stmt->close();
    }
?>
