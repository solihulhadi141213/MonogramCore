<?php
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";

    $now = date('Y-m-d H:i:s');
    if (empty($SessionIdAkses)) {
        echo '<span class="text-danger">Sesi Akses Sudah Berakhir, Silakan Login Ulang</span>';
        exit;
    }

    $url_provider     = $_POST['url_provider'] ?? '';
    $port_gateway     = $_POST['port_gateway'] ?? '';
    $email_gateway    = $_POST['email_gateway'] ?? '';
    $password_gateway = $_POST['password_gateway'] ?? '';
    $nama_pengirim    = $_POST['nama_pengirim'] ?? '';
    $url_service      = $_POST['url_service'] ?? '';

    $stmt = $Conn->prepare("UPDATE setting_email_gateway SET 
        email_gateway = ?,
        password_gateway = ?,
        url_provider = ?,
        port_gateway = ?,
        nama_pengirim = ?,
        url_service = ?
        WHERE id_setting_email_gateway = 1");

    if ($stmt === false) {
        echo '<span class="text-danger">Gagal menyiapkan pembaruan pengaturan email.</span>';
        exit;
    }

    $stmt->bind_param("ssssss", $email_gateway, $password_gateway, $url_provider, $port_gateway, $nama_pengirim, $url_service);
    $Update = $stmt->execute();
    $stmt->close();

    if ($Update) {
        $InputLog = addLog($Conn, $SessionIdAkses, $now, "Setting", "Setting Email");
        if ($InputLog === "Success") {
            $_SESSION["NotifikasiSwal"] = "Simpan Setting Email Berhasil";
            echo '<span class="text-success" id="NotifikasiSimpanSettingEmailBerhasil">Success</span>';
        } else {
            echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan Log</small>';
        }
    } else {
        echo '<span class="text-danger">Gagal menyimpan pengaturan email gateway.</span>';
    }
?>
