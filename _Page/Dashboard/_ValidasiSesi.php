<?php
    // Berkas pendukung: memastikan data dashboard hanya diberikan kepada pengguna yang sudah login.
    // Tidak memakai _Config/Session.php karena dashboard memuat ulang data setiap 15 detik,
    // sehingga masa berlaku login akan terus diperpanjang walaupun pengguna tidak aktif.
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include __DIR__ . "/../../_Config/Connection.php";
    include __DIR__ . "/../../_Config/GlobalFunction.php";
    session_start();
    session_write_close();
    date_default_timezone_set('Asia/Jakarta');

    // Cocokkan sesi dengan token login yang masih berlaku
    $id_akses = (int)($_SESSION['id_akses'] ?? 0);
    $token    = (string)($_SESSION['login_token'] ?? '');
    $mode     = (string)($_SESSION['mode_akses'] ?? '');
    $sekarang = WaktuUtc();
    $stmt = $Conn->prepare("SELECT * FROM akses_login WHERE id_akses = ? AND token = ? AND kategori = ? AND date_expired >= ?");
    $stmt->bind_param("isss", $id_akses, $token, $mode, $sekarang);
    $stmt->execute();
    $DataAksesLogin = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (empty($DataAksesLogin)) {
        http_response_code(401);
        echo json_encode(["status" => "Error", "message" => "Sesi akses sudah berakhir. Silakan login ulang."]);
        exit;
    }
?>
