<?php
    // Validasi sesi, izin, token CSRF, dan isian form.
    $KodeIzin  = 'Edit Email Gateway';
    $WajibCsrf = true;
    $WajibData = true;
    include "_ValidasiRequest.php";
    include "_ValidasiForm.php";

    // Nonaktifkan profil lain dan simpan data dalam satu transaksi agar hanya satu profil aktif.
    $Berhasil = false;
    $Conn->begin_transaction();
    try {
        $Lanjut = true;
        if ($status === 1) {
            $stmt = $Conn->prepare("UPDATE setting_email_gateway SET status = 0 WHERE status = 1");
            $Lanjut = $stmt->execute();
            $stmt->close();
        }
        $stmt = $Conn->prepare("UPDATE setting_email_gateway SET email_gateway = ?, password_gateway = ?, url_provider = ?, port_gateway = ?, nama_pengirim = ?, url_service = ?, status = ? WHERE id_setting_email_gateway = ?");
        $stmt->bind_param("ssssssii", $email_gateway, $password_gateway, $url_provider, $port_gateway, $nama_pengirim, $url_service, $status, $id_setting_email_gateway);
        $Berhasil = $Lanjut && $stmt->execute() && $Conn->commit();
        $stmt->close();
        if (!$Berhasil) {
            $Conn->rollback();
        }
    } catch (Throwable $e) {
        $Berhasil = false;
        $Conn->rollback();
        error_log('Edit Email Gateway: ' . $e->getMessage());
    }

    // Catat log dan kirim hasil ke halaman.
    if ($Berhasil) {
        addLog($Conn, $SessionIdAkses, $now, "Setting Email", "Edit Email Gateway");
        echo '<small class="text-success" id="NotifikasiEditEmailBerhasil">Success</small>';
    } else {
        echo '<div class="alert alert-danger mb-0"><small>Terjadi kesalahan pada saat menyimpan pengaturan email.</small></div>';
    }
?>
