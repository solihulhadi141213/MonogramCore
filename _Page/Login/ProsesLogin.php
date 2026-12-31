<?php
    session_start();
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";

    // Waktu sesi login disimpan dalam UTC
    $date_creat = WaktuUtc();
    $expired_seconds = 60 * 60; // 1 jam
    $date_expired = calculateExpirationTimeFromDateTime($date_creat, $expired_seconds * 1000);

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
    $password = (string)$_POST["password"];

    // Ambil dan validasi zona waktu perangkat user
    $local_timezone_user = ValidasiZonaWaktu($_POST["local_timezone_user"] ?? "");

    // Periksa kredensial pengguna pada tabel akses menggunakan prepared statement
    $stmt = $Conn->prepare("SELECT id_akses, password FROM akses WHERE email_akses = ? LIMIT 1");
    if ($stmt === false) {
        echo '<div class="alert alert-danger text-center mb-0">Terjadi kesalahan pada sistem. Silakan coba lagi.</div>';
        exit;
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $DataAkses = $result->fetch_assoc();
    $stmt->close();

    // Cocokkan password dengan hash yang tersimpan
    if (!$DataAkses || !VerifikasiPassword($password, $DataAkses["password"])) {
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

    // Perbarui hash MD5 atau hash dengan parameter lama; kegagalan di sini tidak membatalkan login
    if (password_needs_rehash($DataAkses["password"], PASSWORD_DEFAULT)) {
        // Login versi lama mengabaikan spasi di awal dan akhir password
        $passwordBaru = HashPasswordLama($DataAkses["password"]) ? trim($password) : $password;
        SimpanPasswordAkses($Conn, $id_akses, $passwordBaru);
    }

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
    $token = bin2hex(random_bytes(16));
    $insertTokenStmt = $Conn->prepare("INSERT INTO akses_login (id_akses, kategori, token, date_creat, date_expired, local_timezone_user) VALUES (?, ?, ?, ?, ?, ?)");
    if ($insertTokenStmt === false) {
        echo '<div class="alert alert-danger text-center mb-0">Terjadi kesalahan saat membuat sesi login.</div>';
        exit;
    }
    $insertTokenStmt->bind_param("isssss", $id_akses, $kategori, $token, $date_creat, $date_expired, $local_timezone_user);
    $InputAksesLogin = $insertTokenStmt->execute();
    $insertTokenStmt->close();

    if ($InputAksesLogin) {
        addLog($Conn, $id_akses, $date_creat, 'Akses', 'Login');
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
