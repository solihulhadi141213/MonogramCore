<?php
    // Validasi sesi, izin hapus, token CSRF, dan keberadaan data.
    $KodeIzin  = 'Hapus Email Gateway';
    $WajibCsrf = true;
    $WajibData = true;
    include "_ValidasiRequest.php";

    // Hapus profil lalu catat log.
    $Hapus = false;
    $stmt  = $Conn->prepare("DELETE FROM setting_email_gateway WHERE id_setting_email_gateway = ?");
    if ($stmt !== false) {
        $stmt->bind_param("i", $id_setting_email_gateway);
        $Hapus = $stmt->execute();
        $stmt->close();
    }
    if ($Hapus) {
        addLog($Conn, $SessionIdAkses, $now, "Setting Email", "Hapus Email Gateway");
        echo '<small class="text-success" id="NotifikasiHapusEmailBerhasil">Success</small>';
    } else {
        echo '<div class="alert alert-danger mb-0"><small>Terjadi kesalahan pada saat menghapus pengaturan email.</small></div>';
    }
?>
