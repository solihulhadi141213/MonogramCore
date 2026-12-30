<?php
/**
 * Script Instalasi CLI MonogramCore
 * Menjalankan pemeriksaan .env, konfigurasi koneksi database,
 * serta pembuatan dan impor skema database dari _Database/Schema.sql.
 */

// Pastikan script hanya dijalankan melalui CLI
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Script ini hanya dapat dijalankan melalui CLI (php install.php).\n";
    exit(1);
}

// =====================================================================
// KONSTANTA & PATH FILE
// =====================================================================
$baseDir = __DIR__;
$envFile = $baseDir . DIRECTORY_SEPARATOR . '.env';
$envExampleFile = $baseDir . DIRECTORY_SEPARATOR . '.env.example';
$schemaFile = $baseDir . DIRECTORY_SEPARATOR . '_Database' . DIRECTORY_SEPARATOR . 'Schema.sql';
$featureRoleFile = $baseDir . DIRECTORY_SEPARATOR . '_Database' . DIRECTORY_SEPARATOR . 'feature_role.json';

// =====================================================================
// FUNGSI HELPER CLI & ENV
// =====================================================================

/**
 * Menghasilkan UUID v4 sepanjang 36 karakter.
 */
function generateUuid36(): string
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

/**
 * Menampilkan pesan ke stdout dengan baris baru.
 */
function println(string $message = ''): void
{
    echo $message . PHP_EOL;
}

/**
 * Membaca input dari CLI dengan nilai default opsional.
 */
function promptInput(string $label, string $default = '', bool $allowEmpty = false): string
{
    while (true) {
        $defaultText = ($default !== '') ? " [{$default}]" : '';
        echo "{$label}{$defaultText}: ";
        $line = fgets(STDIN);
        if ($line === false) {
            return $default;
        }
        $input = trim($line);

        if ($input === '') {
            if ($default !== '' || $allowEmpty) {
                return $default;
            }
            println("  [!] Nilai tidak boleh kosong.");
            continue;
        }

        return $input;
    }
}

/**
 * Mem-parsing file .env atau .env.example menjadi array asosiatif.
 */
function parseEnvFile(string $filePath): array
{
    $values = [];
    if (!file_exists($filePath)) {
        return $values;
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return $values;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || strpos($trimmed, '#') === 0) {
            continue;
        }

        $parts = explode('=', $trimmed, 2);
        if (count($parts) !== 2) {
            continue;
        }

        $key = trim($parts[0]);
        $val = trim($parts[1]);

        // Hapus tanda kutip pembungkus jika ada
        if (
            (substr($val, 0, 1) === '"' && substr($val, -1) === '"') ||
            (substr($val, 0, 1) === "'" && substr($val, -1) === "'")
        ) {
            $val = substr($val, 1, -1);
        }

        $values[$key] = $val;
    }

    return $values;
}

/**
 * Memeriksa apakah konfigurasi .env sudah terisi dengan nilai yang valid.
 */
function isEnvConfigured(array $envData, array $requiredKeys): bool
{
    $placeholders = ['YOUR_BD', 'YOUR_PASSWORD', 'YOUR_DB_NAME'];

    foreach ($requiredKeys as $key) {
        if (!array_key_exists($key, $envData)) {
            return false;
        }

        $val = trim((string)$envData[$key]);
        if (in_array($val, $placeholders, true)) {
            return false;
        }

        // DBPASSWORD boleh kosong (misal root tanpa password di localhost)
        if ($key !== 'DBPASSWORD' && $val === '') {
            return false;
        }
    }

    return true;
}

/**
 * Menulis file .env berdasarkan template .env.example dan nilai input user.
 */
function writeEnvFromExample(string $envExampleFile, string $envFile, array $newValues): bool
{
    $lines = file($envExampleFile, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        return false;
    }

    $outputLines = [];
    $writtenKeys = [];

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || strpos($trimmed, '#') === 0) {
            $outputLines[] = $line;
            continue;
        }

        $parts = explode('=', $trimmed, 2);
        if (count($parts) === 2) {
            $key = trim($parts[0]);
            if (array_key_exists($key, $newValues)) {
                $escapedVal = str_replace('"', '\"', $newValues[$key]);
                $outputLines[] = "{$key} = \"{$escapedVal}\"";
                $writtenKeys[$key] = true;
                continue;
            }
        }

        $outputLines[] = $line;
    }

    // Tambahkan key tambahan jika ada yang belum tertulis
    foreach ($newValues as $key => $val) {
        if (!isset($writtenKeys[$key])) {
            $escapedVal = str_replace('"', '\"', $val);
            $outputLines[] = "{$key} = \"{$escapedVal}\"";
        }
    }

    $content = implode(PHP_EOL, $outputLines) . PHP_EOL;
    return file_put_contents($envFile, $content) !== false;
}

/**
 * Membuat kunci enkripsi password email pada .env jika belum ada.
 * Kunci yang sudah ada tidak pernah diganti agar password tersimpan tetap dapat dibuka.
 */
function ensureEmailEncryptionKey(string $envFile): string
{
    $envData = parseEnvFile($envFile);
    if (trim($envData['EMAIL_ENCRYPTION_KEY'] ?? '') !== '') {
        return 'ada';
    }

    $content = file_get_contents($envFile);
    if ($content === false) {
        return 'gagal';
    }
    $line = 'EMAIL_ENCRYPTION_KEY = "' . base64_encode(random_bytes(32)) . '"';
    $pattern = '/^[ \t]*EMAIL_ENCRYPTION_KEY[ \t]*=[^\r\n]*/m';
    if (preg_match($pattern, $content) === 1) {
        $content = preg_replace($pattern, $line, $content, 1);
    } else {
        $content = rtrim($content) . PHP_EOL . PHP_EOL
            . '# Kunci enkripsi password email gateway. Jangan diubah atau dihapus.' . PHP_EOL
            . $line . PHP_EOL;
    }
    return file_put_contents($envFile, $content) !== false ? 'dibuat' : 'gagal';
}

// =====================================================================
// PROSES UTAMA INSTALASI
// =====================================================================

println("====================================================");
println("         MonogramCore CLI Installer");
println("====================================================");
println();

// Validasi keberadaan file .env.example dan _Database/Schema.sql
if (!file_exists($envExampleFile)) {
    println("[ERROR] File .env.example tidak ditemukan di: {$envExampleFile}");
    exit(1);
}

if (!file_exists($schemaFile)) {
    println("[ERROR] File Schema.sql tidak ditemukan di: {$schemaFile}");
    exit(1);
}

$exampleEnv = parseEnvFile($envExampleFile);
// Kunci enkripsi dibuat otomatis sehingga tidak termasuk input wajib
$requiredKeys = array_values(array_diff(array_keys($exampleEnv), ['EMAIL_ENCRYPTION_KEY']));
if (empty($requiredKeys)) {
    $requiredKeys = ['SERVERNAME', 'DBUSERNAME', 'DBPASSWORD', 'DBNAME'];
}

// 1. Memeriksa apakah .env sudah ada nilainya atau belum
$currentEnv = parseEnvFile($envFile);
$envExistsAndValid = file_exists($envFile) && isEnvConfigured($currentEnv, $requiredKeys);
$needConfigureEnv = true;

if ($envExistsAndValid) {
    println("[INFO] File .env sudah ada dan telah terisi:");
    foreach ($requiredKeys as $key) {
        $displayVal = ($key === 'DBPASSWORD')
            ? ($currentEnv[$key] === '' ? '(kosong)' : str_repeat('*', strlen($currentEnv[$key])))
            : $currentEnv[$key];
        println("  - {$key} = {$displayVal}");
    }
    println();

    $answer = strtolower(promptInput("Gunakan konfigurasi .env yang sudah ada? (y/n)", "y"));
    if ($answer === 'y' || $answer === 'yes') {
        $needConfigureEnv = false;
    }
} else {
    if (!file_exists($envFile)) {
        println("[INFO] File .env belum ditemukan. Akan dibuat berdasarkan .env.example.");
    } else {
        println("[INFO] File .env ditemukan, namun nilainya belum lengkap/masih default.");
    }
}

// 2. Meminta user mengisi variabel koneksi dan menuliskannya ke .env
if ($needConfigureEnv) {
    println();
    println("Silakan masukkan konfigurasi koneksi database:");

    $newEnv = [];
    foreach ($requiredKeys as $key) {
        $defaultVal = '';
        if (isset($currentEnv[$key]) && !in_array($currentEnv[$key], ['YOUR_BD', 'YOUR_PASSWORD', 'YOUR_DB_NAME'], true)) {
            $defaultVal = $currentEnv[$key];
        } elseif ($key === 'SERVERNAME') {
            $defaultVal = 'localhost';
        } elseif ($key === 'DBUSERNAME') {
            $defaultVal = 'root';
        }

        $allowEmpty = ($key === 'DBPASSWORD');
        if ($key === 'DBPASSWORD') {
            $promptLabel = "DBPASSWORD (kosongkan jika tanpa password)";
            $newEnv[$key] = promptInput($promptLabel, $defaultVal, $allowEmpty);
        } else {
            $newEnv[$key] = promptInput($key, $defaultVal, $allowEmpty);
        }
    }

    // Pertahankan kunci enkripsi yang sudah ada saat .env ditulis ulang
    if (!empty($currentEnv['EMAIL_ENCRYPTION_KEY'])) {
        $newEnv['EMAIL_ENCRYPTION_KEY'] = $currentEnv['EMAIL_ENCRYPTION_KEY'];
    }

    if (!writeEnvFromExample($envExampleFile, $envFile, $newEnv)) {
        println("[ERROR] Gagal menulis file .env.");
        exit(1);
    }

    $currentEnv = $newEnv;
    println("[OK] Konfigurasi berhasil disimpan ke .env.");
}

// Menyiapkan kunci enkripsi password email gateway
$keyStatus = ensureEmailEncryptionKey($envFile);
if ($keyStatus === 'gagal') {
    println("[ERROR] Gagal menyimpan EMAIL_ENCRYPTION_KEY ke .env.");
    exit(1);
}
println($keyStatus === 'dibuat'
    ? "[OK] Kunci enkripsi email dibuat di .env. Simpan cadangan .env di tempat aman."
    : "[INFO] Kunci enkripsi email sudah tersedia di .env.");

// 3. Membuat database berdasarkan _Database/Schema.sql dan koneksi .env
println();
println("Memulai proses koneksi dan pembuatan database...");

$servername = $currentEnv['SERVERNAME'] ?? 'localhost';
$dbusername = $currentEnv['DBUSERNAME'] ?? 'root';
$dbpassword = $currentEnv['DBPASSWORD'] ?? '';
$dbname = $currentEnv['DBNAME'] ?? '';

if (!preg_match('/^[a-zA-Z0-9_]+$/', $dbname)) {
    println("[ERROR] Nama database '{$dbname}' tidak valid. Gunakan hanya huruf, angka, dan underscore.");
    exit(1);
}

// Matikan exception mode mysqli agar error ditangani secara manual dengan rapi
mysqli_report(MYSQLI_REPORT_OFF);

$conn = @new mysqli($servername, $dbusername, $dbpassword);
if ($conn->connect_error) {
    println("[ERROR] Koneksi ke MySQL gagal: " . $conn->connect_error);
    exit(1);
}
println("[OK] Terhubung ke server MySQL ({$servername}).");

// Nilai bawaan CURRENT_TIMESTAMP dicatat dalam UTC, sama seperti koneksi aplikasi
$conn->query("SET time_zone = '+00:00'");

// Buat database jika belum ada
$createDbSql = "CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci";
if (!$conn->query($createDbSql)) {
    println("[ERROR] Gagal membuat database '{$dbname}': " . $conn->error);
    $conn->close();
    exit(1);
}
println("[OK] Database '{$dbname}' siap digunakan.");

if (!$conn->select_db($dbname)) {
    println("[ERROR] Gagal memilih database '{$dbname}': " . $conn->error);
    $conn->close();
    exit(1);
}

// Periksa apakah database sudah memiliki tabel
$skipSchemaImport = false;
$checkTables = $conn->query("SHOW TABLES");
if ($checkTables && $checkTables->num_rows > 0) {
    println("[WARNING] Database '{$dbname}' sudah memiliki {$checkTables->num_rows} tabel.");
    $confirmImport = strtolower(promptInput("Schema.sql tidak menggunakan DROP TABLE dan akan berhenti jika tabel sudah ada. Lanjutkan impor Schema.sql? (y/n)", "n"));
    if ($confirmImport !== 'y' && $confirmImport !== 'yes') {
        $skipSchemaImport = true;
        $confirmSeed = strtolower(promptInput("Lewati impor Schema.sql. Lanjutkan inisialisasi data default Admin & fitur akses? (y/n)", "y"));
        if ($confirmSeed !== 'y' && $confirmSeed !== 'yes') {
            println("[INFO] Proses instalasi dihentikan. Konfigurasi .env tetap tersimpan.");
            $conn->close();
            exit(0);
        }
    }
}

if (!$skipSchemaImport) {
    // Baca dan eksekusi _Database/Schema.sql
    $schemaSql = file_get_contents($schemaFile);
    if ($schemaSql === false || trim($schemaSql) === '') {
        println("[ERROR] Gagal membaca isi file _Database/Schema.sql.");
        $conn->close();
        exit(1);
    }

    println("Mengimpor struktur database dari _Database/Schema.sql...");
    if (!$conn->multi_query($schemaSql)) {
        println("[ERROR] Gagal mengeksekusi Schema.sql: " . $conn->error);
        $conn->close();
        exit(1);
    }

    // Iterasi seluruh hasil multi_query untuk memastikan semua statement sukses
    $queryIndex = 1;
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
        if ($conn->errno) {
            println("[ERROR] Terjadi kesalahan pada statement ke-{$queryIndex}: " . $conn->error);
            $conn->close();
            exit(1);
        }
        $queryIndex++;
    } while ($conn->more_results() && $conn->next_result());

    println("[OK] Impor _Database/Schema.sql ke database '{$dbname}' selesai dengan sukses!");
}

// 4. Inisialisasi data default Admin, fitur akses, referensi, dan izin akses
println();
println("Memulai inisialisasi entitas, fitur, dan akun Admin default...");

// 4a. Membuat entitas akses default "Admin"
$adminRoleName = 'Admin';
$adminRoleDesc = 'Level Akses Default';
$uuidAdminEntitas = '';

$stmtCheckEntitas = $conn->prepare("SELECT uuid_akses_entitas FROM akses_entitas WHERE akses = ? LIMIT 1");
if ($stmtCheckEntitas === false) {
    println("[ERROR] Gagal menyiapkan query cek akses_entitas: " . $conn->error);
    $conn->close();
    exit(1);
}
$stmtCheckEntitas->bind_param("s", $adminRoleName);
$stmtCheckEntitas->execute();
$resEntitas = $stmtCheckEntitas->get_result();
if ($rowEntitas = $resEntitas->fetch_assoc()) {
    $uuidAdminEntitas = $rowEntitas['uuid_akses_entitas'];
    println("[INFO] Entitas akses '{$adminRoleName}' sudah ada (UUID: {$uuidAdminEntitas}).");
}
$stmtCheckEntitas->close();

if ($uuidAdminEntitas === '') {
    $uuidAdminEntitas = generateUuid36();
    $stmtInsEntitas = $conn->prepare("INSERT INTO akses_entitas (uuid_akses_entitas, akses, keterangan) VALUES (?, ?, ?)");
    if ($stmtInsEntitas === false) {
        println("[ERROR] Gagal menyiapkan query insert akses_entitas: " . $conn->error);
        $conn->close();
        exit(1);
    }
    $stmtInsEntitas->bind_param("sss", $uuidAdminEntitas, $adminRoleName, $adminRoleDesc);
    if (!$stmtInsEntitas->execute()) {
        println("[ERROR] Gagal menyimpan entitas akses Admin: " . $stmtInsEntitas->error);
        $stmtInsEntitas->close();
        $conn->close();
        exit(1);
    }
    $stmtInsEntitas->close();
    println("[OK] Entitas akses '{$adminRoleName}' berhasil dibuat.");
}

// 4b. Membuat record pada tabel akses_fitur sesuai _Database/feature_role.json
if (!file_exists($featureRoleFile)) {
    println("[ERROR] File feature_role.json tidak ditemukan di: {$featureRoleFile}");
    $conn->close();
    exit(1);
}

$featureRoleJson = file_get_contents($featureRoleFile);
$featureGroups = json_decode($featureRoleJson, true);
if (!is_array($featureGroups)) {
    println("[ERROR] Gagal mem-parsing _Database/feature_role.json. Pastikan format JSON valid.");
    $conn->close();
    exit(1);
}

$allFeatures = [];
$stmtCheckFitur = $conn->prepare("SELECT id_akses_fitur FROM akses_fitur WHERE kode = ? LIMIT 1");
$stmtInsFitur = $conn->prepare("INSERT INTO akses_fitur (kode, nama, kategori, keterangan) VALUES (?, ?, ?, ?)");

if ($stmtCheckFitur === false || $stmtInsFitur === false) {
    println("[ERROR] Gagal menyiapkan query akses_fitur: " . $conn->error);
    $conn->close();
    exit(1);
}

$insertedFiturCount = 0;
foreach ($featureGroups as $group) {
    $kategori = trim((string)($group['kategori'] ?? ''));
    $fiturList = $group['fitur'] ?? [];
    if ($kategori === '' || !is_array($fiturList)) {
        continue;
    }

    foreach ($fiturList as $fitur) {
        $kode = trim((string)($fitur['kode'] ?? ''));
        $nama = trim((string)($fitur['nama'] ?? ''));
        $keterangan = trim((string)($fitur['keterangan'] ?? ''));
        if ($kode === '' || $nama === '') {
            continue;
        }

        $idFitur = 0;
        $stmtCheckFitur->bind_param("s", $kode);
        $stmtCheckFitur->execute();
        $resFitur = $stmtCheckFitur->get_result();
        if ($rowFitur = $resFitur->fetch_assoc()) {
            $idFitur = (int)$rowFitur['id_akses_fitur'];
        } else {
            $stmtInsFitur->bind_param("ssss", $kode, $nama, $kategori, $keterangan);
            if (!$stmtInsFitur->execute()) {
                println("[ERROR] Gagal menyimpan fitur '{$kode}': " . $stmtInsFitur->error);
                $stmtCheckFitur->close();
                $stmtInsFitur->close();
                $conn->close();
                exit(1);
            }
            $idFitur = (int)$conn->insert_id;
            $insertedFiturCount++;
        }

        $allFeatures[] = [
            'id_akses_fitur' => $idFitur,
            'kode' => $kode,
            'nama' => $nama,
            'kategori' => $kategori,
        ];
    }
}
$stmtCheckFitur->close();
$stmtInsFitur->close();
println("[OK] Sinkronisasi akses_fitur selesai (" . count($allFeatures) . " total fitur, {$insertedFiturCount} baru ditambahkan).");

// 4c. Membuat record pada tabel akses_referensi untuk entitas Admin (semua fitur)
$stmtCheckRef = $conn->prepare("SELECT id_akses_referensi FROM akses_referensi WHERE uuid_akses_entitas = ? AND id_akses_fitur = ? LIMIT 1");
$stmtInsRef = $conn->prepare("INSERT INTO akses_referensi (uuid_akses_entitas, id_akses_fitur) VALUES (?, ?)");

if ($stmtCheckRef === false || $stmtInsRef === false) {
    println("[ERROR] Gagal menyiapkan query akses_referensi: " . $conn->error);
    $conn->close();
    exit(1);
}

$insertedRefCount = 0;
foreach ($allFeatures as $fitur) {
    $idFitur = $fitur['id_akses_fitur'];
    $stmtCheckRef->bind_param("si", $uuidAdminEntitas, $idFitur);
    $stmtCheckRef->execute();
    $resRef = $stmtCheckRef->get_result();
    if (!$resRef->fetch_assoc()) {
        $stmtInsRef->bind_param("si", $uuidAdminEntitas, $idFitur);
        if (!$stmtInsRef->execute()) {
            println("[ERROR] Gagal menyimpan akses_referensi untuk fitur ID {$idFitur}: " . $stmtInsRef->error);
            $stmtCheckRef->close();
            $stmtInsRef->close();
            $conn->close();
            exit(1);
        }
        $insertedRefCount++;
    }
}
$stmtCheckRef->close();
$stmtInsRef->close();
println("[OK] Sinkronisasi akses_referensi untuk entitas Admin selesai ({$insertedRefCount} baru ditambahkan).");

// 4d. Membuat user Admin jika belum ada dan mengisi tabel akses_ijin (semua fitur)
$idAdminUser = 0;
$stmtCheckAdmin = $conn->prepare("SELECT id_akses, nama_akses, email_akses FROM akses WHERE akses = ? LIMIT 1");
if ($stmtCheckAdmin === false) {
    println("[ERROR] Gagal menyiapkan query cek user Admin: " . $conn->error);
    $conn->close();
    exit(1);
}
$stmtCheckAdmin->bind_param("s", $adminRoleName);
$stmtCheckAdmin->execute();
$resAdmin = $stmtCheckAdmin->get_result();
if ($rowAdmin = $resAdmin->fetch_assoc()) {
    $idAdminUser = (int)$rowAdmin['id_akses'];
    println("[INFO] User Admin sudah ada: {$rowAdmin['nama_akses']} ({$rowAdmin['email_akses']}).");
}
$stmtCheckAdmin->close();

if ($idAdminUser === 0) {
    println();
    println("Buat akun user Admin default:");
    $adminName = promptInput("Nama Lengkap Admin", "Administrator");
    while (true) {
        $adminEmail = promptInput("Email Admin", "admin@monogramcore.local");
        if (filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            break;
        }
        println("  [!] Format email tidak valid.");
    }
    $adminPasswordPlain = promptInput("Password Admin", "admin123");
    $adminPasswordHash = password_hash($adminPasswordPlain, PASSWORD_DEFAULT);

    $stmtInsAdmin = $conn->prepare("INSERT INTO akses (nama_akses, email_akses, password, akses) VALUES (?, ?, ?, ?)");
    if ($stmtInsAdmin === false) {
        println("[ERROR] Gagal menyiapkan query insert user Admin: " . $conn->error);
        $conn->close();
        exit(1);
    }
    $stmtInsAdmin->bind_param("ssss", $adminName, $adminEmail, $adminPasswordHash, $adminRoleName);
    if (!$stmtInsAdmin->execute()) {
        println("[ERROR] Gagal membuat user Admin: " . $stmtInsAdmin->error);
        $stmtInsAdmin->close();
        $conn->close();
        exit(1);
    }
    $idAdminUser = (int)$conn->insert_id;
    $stmtInsAdmin->close();
    println("[OK] User Admin '{$adminName}' ({$adminEmail}) berhasil dibuat (ID: {$idAdminUser}).");
}

$stmtCheckIjin = $conn->prepare("SELECT id_akses_ijin FROM akses_ijin WHERE id_akses = ? AND id_akses_fitur = ? LIMIT 1");
$stmtInsIjin = $conn->prepare("INSERT INTO akses_ijin (id_akses, id_akses_fitur, kode, nama, kategori) VALUES (?, ?, ?, ?, ?)");

if ($stmtCheckIjin === false || $stmtInsIjin === false) {
    println("[ERROR] Gagal menyiapkan query akses_ijin: " . $conn->error);
    $conn->close();
    exit(1);
}

$insertedIjinCount = 0;
foreach ($allFeatures as $fitur) {
    $idFitur = $fitur['id_akses_fitur'];
    $stmtCheckIjin->bind_param("ii", $idAdminUser, $idFitur);
    $stmtCheckIjin->execute();
    $resIjin = $stmtCheckIjin->get_result();
    if (!$resIjin->fetch_assoc()) {
        $stmtInsIjin->bind_param("iisss", $idAdminUser, $idFitur, $fitur['kode'], $fitur['nama'], $fitur['kategori']);
        if (!$stmtInsIjin->execute()) {
            println("[ERROR] Gagal menyimpan akses_ijin untuk fitur '{$fitur['kode']}': " . $stmtInsIjin->error);
            $stmtCheckIjin->close();
            $stmtInsIjin->close();
            $conn->close();
            exit(1);
        }
        $insertedIjinCount++;
    }
}
$stmtCheckIjin->close();
$stmtInsIjin->close();
println("[OK] Sinkronisasi akses_ijin untuk user Admin selesai ({$insertedIjinCount} baru ditambahkan).");

$conn->close();

println();
println("[OK] Proses instalasi dan inisialisasi selesai dengan sukses!");
println("====================================================");
exit(0);
