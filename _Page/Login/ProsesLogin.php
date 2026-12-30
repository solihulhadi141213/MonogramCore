<?php
    session_start();
    include "../../_Config/Connection.php";
    date_default_timezone_set('Asia/Jakarta');

    $date_creat = date('Y-m-d H:i:s');
    $expired_seconds = 60 * 60; // 1 jam
    $date_expired = date('Y-m-d H:i:s', strtotime($date_creat) + $expired_seconds);

    // Fungsi untuk membuat token sesi yang aman
    function generateToken($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }

    // Fungsi untuk membersihkan input
    function validateAndSanitizeInput($data) {
        return htmlspecialchars(stripslashes(trim($data)));
    }

    // Validasi input email dan password
    if (empty($_POST["email"])) {
        echo '<div class="alert alert-danger text-center mb-0">Email tidak boleh kosong.</div>';
        exit;
    }
    if (empty($_POST["password"])) {
        echo '<div class="alert alert-danger text-center mb-0">Password tidak boleh kosong.</div>';
        exit;
    }

    $email = validateAndSanitizeInput($_POST["email"]);
    $password = validateAndSanitizeInput($_POST["password"]);
    $passwordMd5 = md5($password);

    // Ambil dan validasi zona waktu perangkat user
    $rawTimezone = !empty($_POST["local_timezone_user"]) ? trim($_POST["local_timezone_user"]) : 'Asia/Jakarta';
    if (in_array($rawTimezone, DateTimeZone::listIdentifiers(), true)) {
        $local_timezone_user = $rawTimezone;
    } else {
        $local_timezone_user = 'Asia/Jakarta';
    }

    // Periksa kredensial pengguna pada tabel akses menggunakan prepared statement
    $stmt = $Conn->prepare("SELECT id_akses FROM akses WHERE email_akses = ? AND password = ? LIMIT 1");
    if ($stmt === false) {
        echo '<div class="alert alert-danger text-center mb-0">Terjadi kesalahan pada sistem. Silakan coba lagi.</div>';
        exit;
    }

    $stmt->bind_param("ss", $email, $passwordMd5);
    $stmt->execute();
    $result = $stmt->get_result();
    $DataAkses = $result->fetch_assoc();
    $stmt->close();

    if (!$DataAkses) {
        echo '
            <div class="alert alert-danger text-center mb-0">
                <b>Opss!</b><br>
                Kombinasi Password dan Email yang anda gunakan tidak valid.
            </div>
        ';
        exit;
    }

    $id_akses = (int)$DataAkses["id_akses"];
    $kategori = "Akses";

    // Hapus token login lama milik user
    $deleteTokenStmt = $Conn->prepare("DELETE FROM akses_login WHERE id_akses = ? AND kategori = ?");
    if ($deleteTokenStmt === false) {
        echo '<div class="alert alert-danger text-center mb-0">Terjadi kesalahan saat memperbarui sesi login.</div>';
        exit;
    }
    $deleteTokenStmt->bind_param("is", $id_akses, $kategori);
    $deleteTokenStmt->execute();
    $deleteTokenStmt->close();

    // Buat token login baru dan simpan zona waktu perangkat user
    $token = generateToken();
    $insertTokenStmt = $Conn->prepare("INSERT INTO akses_login (id_akses, kategori, token, date_creat, date_expired, local_timezone_user) VALUES (?, ?, ?, ?, ?, ?)");
    if ($insertTokenStmt === false) {
        echo '<div class="alert alert-danger text-center mb-0">Terjadi kesalahan saat membuat sesi login.</div>';
        exit;
    }
    $insertTokenStmt->bind_param("isssss", $id_akses, $kategori, $token, $date_creat, $date_expired, $local_timezone_user);
    $InputAksesLogin = $insertTokenStmt->execute();
    $insertTokenStmt->close();

    if ($InputAksesLogin) {
        echo '<span id="NotifikasiProsesLoginBerhasil">Success</span>';
        $_SESSION["mode_akses"] = $kategori;
        $_SESSION["id_akses"] = $id_akses;
        $_SESSION["login_token"] = $token;
        $_SESSION["local_timezone_user"] = $local_timezone_user;
        $_SESSION["NotifikasiSwal"] = "Login Berhasil";
    } else {
        echo '
            <div class="alert alert-danger text-center mb-0">
                <b>Opss!</b><br>
                Terjadi kesalahan pada saat membuat sesi login.
            </div>
        ';
    }
?>
