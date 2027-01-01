<?php
    session_start();
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";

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

    // Perbarui hash MD5 atau hash dengan parameter lama; kegagalan di sini tidak membatalkan login
    if (password_needs_rehash($DataAkses["password"], PASSWORD_DEFAULT)) {
        // Login versi lama mengabaikan spasi di awal dan akhir password
        $passwordBaru = HashPasswordLama($DataAkses["password"]) ? trim($password) : $password;
        SimpanPasswordAkses($Conn, $id_akses, $passwordBaru);
    }

    // Buat sesi login baru beserta zona waktu perangkat user
    try {
        $berhasil = BuatSesiLogin($Conn, $id_akses, $local_timezone_user);
    } catch (Throwable $e) {
        error_log('Login: ' . $e->getMessage());
        $berhasil = false;
    }
    if ($berhasil) {
        echo '<span id="NotifikasiProsesLoginBerhasil">Success</span>';
    } else {
        echo '
            <div class="alert alert-danger text-center mb-0">
                <b>Opss!</b><br>
                Terjadi kesalahan pada saat membuat sesi login.
            </div>
        ';
    }
?>
