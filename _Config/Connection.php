<?php
    // Konfigurasi koneksi database menggunakan file .env
    $envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';

    if (!file_exists($envPath)) {
        die("Connection failed: File .env tidak ditemukan.");
    }

    // Membaca dan mem-parsing variabel dari file .env
    $envConfig = [];
    $envLines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($envLines !== false) {
        foreach ($envLines as $line) {
            $trimmedLine = trim($line);
            if ($trimmedLine === '' || strpos($trimmedLine, '#') === 0) {
                continue;
            }

            $parts = explode('=', $trimmedLine, 2);
            if (count($parts) !== 2) {
                continue;
            }

            $key = trim($parts[0]);
            $value = trim($parts[1]);

            // Hapus tanda kutip pembungkus jika ada
            if (
                (substr($value, 0, 1) === '"' && substr($value, -1) === '"') ||
                (substr($value, 0, 1) === "'" && substr($value, -1) === "'")
            ) {
                $value = substr($value, 1, -1);
            }

            $envConfig[$key] = $value;
        }
    }

    // Menetapkan variabel koneksi dari .env
    $servername = $envConfig['SERVERNAME'] ?? '';
    $username   = $envConfig['DBUSERNAME'] ?? '';
    $password   = $envConfig['DBPASSWORD'] ?? '';
    $db         = $envConfig['DBNAME'] ?? '';

    if ($servername === '' || $username === '') {
        die("Connection failed: Konfigurasi SERVERNAME atau DBUSERNAME pada .env belum diisi.");
    }

    // The installer needs a server connection before the configured database exists.
    if (defined('KOPERASI_INSTALL_MODE') && KOPERASI_INSTALL_MODE) {
        $Conn = new mysqli($servername, $username, $password);
    } else {
        if ($db === '') {
            die("Connection failed: Konfigurasi DBNAME pada .env belum diisi.");
        }
        $Conn = new mysqli($servername, $username, $password, $db);
    }

    // Check connection
    if ($Conn->connect_error) {
        die("Connection failed: " . $Conn->connect_error);
    }

    // Seluruh waktu di database memakai UTC, termasuk nilai bawaan CURRENT_TIMESTAMP
    // MariaDB 11.6.2 ke atas: samakan penguncian data dengan MySQL agar penyimpanan bersamaan tidak gagal (error 1020).
    // Bagian /*M! */ hanya dibaca MariaDB versi tersebut dan diabaikan oleh MySQL.
    $Conn->query("SET /*M!110602 innodb_snapshot_isolation = OFF, */ time_zone = '+00:00'");
