<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Tambah Kredensial Google';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_InputSettingGoogle.php";

    // Nonaktifkan kredensial lain lebih dulu agar hanya satu yang aktif, lalu simpan dalam satu proses
    try {
        $Conn->begin_transaction();
        if ($status === 1) {
            $Conn->query("UPDATE setting_google SET status = 0");
        }
        $stmt = $Conn->prepare("INSERT INTO setting_google (credential_env, client_id, client_secret, status) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssi", $credential_env, $client_id, $client_secret, $status);
        $stmt->execute();
        $stmt->close();
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Tambah kredensial Google', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Kredensial Google', 'Input Kredensial Google');
    PesanBerhasil('NotifikasiTambahSettingGoogle');
?>
