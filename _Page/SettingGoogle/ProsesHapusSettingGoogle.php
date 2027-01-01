<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Hapus Kredensial Google';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $DataSettingGoogle = AmbilDataWajib($Conn, 'setting_google', 'id_setting_google', 'Kredensial Google');

    // Hapus data lalu catat log
    try {
        $stmt = $Conn->prepare("DELETE FROM setting_google WHERE id_setting_google = ?");
        $stmt->bind_param("i", $DataSettingGoogle['id_setting_google']);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        PesanErrorServer('Hapus kredensial Google', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Kredensial Google', 'Hapus Kredensial Google');
    PesanBerhasil('NotifikasiHapusSettingGoogle');
?>
