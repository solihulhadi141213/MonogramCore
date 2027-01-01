<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Edit Kredensial Google';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $DataSettingGoogle = AmbilDataWajib($Conn, 'setting_google', 'id_setting_google', 'Kredensial Google');
    $id_setting_google = (int)$DataSettingGoogle['id_setting_google'];
    include "_InputSettingGoogle.php";

    // Nonaktifkan kredensial lain lebih dulu agar hanya satu yang aktif, lalu simpan dalam satu proses
    try {
        $Conn->begin_transaction();
        if ($status === 1) {
            $Conn->query("UPDATE setting_google SET status = 0");
        }
        $stmt = $Conn->prepare("UPDATE setting_google SET credential_env = ?, client_id = ?, client_secret = ?, status = ? WHERE id_setting_google = ?");
        $stmt->bind_param("sssii", $credential_env, $client_id, $client_secret, $status, $id_setting_google);
        $stmt->execute();
        $stmt->close();
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Edit kredensial Google', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Kredensial Google', 'Edit Kredensial Google');
    PesanBerhasil('NotifikasiEditSettingGoogle');
?>
