<?php
/**
 * Sinkronisasi kode fitur dari _Database/feature_role.json ke database.
 * Hanya menambahkan data yang belum ada; data lama tidak diubah atau dihapus.
 *
 * php code-syn.php --cek     melihat data yang akan ditambahkan tanpa menyimpan
 * php code-syn.php           menambahkan kode fitur yang belum ada
 * php code-syn.php --admin   sekaligus memberikan semua izin yang belum dimiliki Admin
 */

// Script hanya boleh dijalankan melalui terminal karena dapat memberikan izin akses
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

// Menampilkan pesan kesalahan lalu menghentikan proses
function Gagal($pesan) {
    fwrite(STDERR, "[GAGAL] {$pesan}" . PHP_EOL);
    exit(1);
}

// Menyamakan penulisan kode karena database tidak membedakan huruf besar dan kecil
function KunciKode($kode) {
    return mb_strtolower(trim((string)$kode), 'UTF-8');
}

// Periksa opsi yang ditulis pengguna
$opsi = array_slice($argv, 1);
if (array_diff($opsi, ['--cek', '--admin'])) {
    Gagal('Opsi tidak dikenal. Gunakan: php code-syn.php [--cek] [--admin]');
}
$HanyaCek  = in_array('--cek', $opsi, true);
$BeriAdmin = in_array('--admin', $opsi, true);

// Baca dan periksa seluruh isi JSON sebelum menyentuh database
$isi      = @file_get_contents(__DIR__ . '/_Database/feature_role.json');
$kelompok = $isi === false ? null : json_decode($isi, true);
if (!is_array($kelompok) || $kelompok === []) {
    Gagal('File _Database/feature_role.json tidak ditemukan atau formatnya tidak valid.');
}
$daftar = [];
foreach ($kelompok as $grup) {
    if (!is_array($grup) || !is_array($grup['fitur'] ?? null)) {
        Gagal('Ada kelompok tanpa daftar fitur pada feature_role.json.');
    }
    foreach ($grup['fitur'] as $fitur) {
        $data = ['kategori' => $grup['kategori'] ?? '', 'kode' => $fitur['kode'] ?? '', 'nama' => $fitur['nama'] ?? '', 'keterangan' => $fitur['keterangan'] ?? ''];
        $data = array_map(fn($nilai) => is_string($nilai) ? trim($nilai) : '', $data);
        foreach (['kategori' => 50, 'kode' => 32, 'nama' => 100] as $kolom => $maksimal) {
            if ($data[$kolom] === '' || mb_strlen($data[$kolom], 'UTF-8') > $maksimal) {
                Gagal("Kolom {$kolom} pada fitur '{$data['kode']}' kosong atau lebih dari {$maksimal} karakter.");
            }
        }
        if (isset($daftar[KunciKode($data['kode'])])) {
            Gagal("Kode '{$data['kode']}' tertulis lebih dari satu kali pada feature_role.json.");
        }
        $daftar[KunciKode($data['kode'])] = $data;
    }
}

try {
    include __DIR__ . '/_Config/Connection.php';
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $Conn->set_charset('utf8mb4');

    // Seluruh penambahan disimpan bersama atau dibatalkan bersama
    $Conn->begin_transaction();

    // Ambil kode fitur yang sudah ada
    $tersimpan = [];
    foreach ($Conn->query("SELECT id_akses_fitur, kode, nama, kategori FROM akses_fitur ORDER BY id_akses_fitur ASC") as $baris) {
        $tersimpan[KunciKode($baris['kode'])] ??= $baris;
    }
    $sebelum = $tersimpan;

    // Tambahkan kode fitur yang belum ada
    $baru = 0;
    $stmt = $Conn->prepare("INSERT INTO akses_fitur (kode, nama, kategori, keterangan) VALUES (?, ?, ?, ?)");
    foreach ($daftar as $kunci => $fitur) {
        if (isset($tersimpan[$kunci])) {
            continue;
        }
        $stmt->bind_param("ssss", $fitur['kode'], $fitur['nama'], $fitur['kategori'], $fitur['keterangan']);
        $stmt->execute();
        $tersimpan[$kunci] = ['id_akses_fitur' => $Conn->insert_id, 'kode' => $fitur['kode'], 'nama' => $fitur['nama'], 'kategori' => $fitur['kategori']];
        echo "[+] {$fitur['kategori']} > {$fitur['kode']}" . PHP_EOL;
        $baru++;
    }
    $stmt->close();

    // Lengkapi izin entitas Admin dan seluruh akun Admin jika diminta
    $referensi = 0;
    $ijin      = 0;
    if ($BeriAdmin) {
        $stmtReferensi = $Conn->prepare("INSERT INTO akses_referensi (uuid_akses_entitas, id_akses_fitur)
            SELECT e.uuid_akses_entitas, f.id_akses_fitur FROM akses_entitas e JOIN akses_fitur f ON f.id_akses_fitur = ?
            WHERE e.akses = 'Admin' AND NOT EXISTS (SELECT 1 FROM akses_referensi r WHERE r.uuid_akses_entitas = e.uuid_akses_entitas AND r.id_akses_fitur = f.id_akses_fitur)");
        $stmtIjin = $Conn->prepare("INSERT INTO akses_ijin (id_akses, id_akses_fitur, kode, nama, kategori)
            SELECT a.id_akses, f.id_akses_fitur, f.kode, f.nama, f.kategori FROM akses a JOIN akses_fitur f ON f.id_akses_fitur = ?
            WHERE a.akses = 'Admin' AND NOT EXISTS (SELECT 1 FROM akses_ijin i WHERE i.id_akses = a.id_akses AND i.id_akses_fitur = f.id_akses_fitur)");
        foreach (array_keys($daftar) as $kunci) {
            $id = (int)$tersimpan[$kunci]['id_akses_fitur'];
            $stmtReferensi->bind_param("i", $id);
            $stmtReferensi->execute();
            $referensi += $stmtReferensi->affected_rows;
            $stmtIjin->bind_param("i", $id);
            $stmtIjin->execute();
            $ijin += $stmtIjin->affected_rows;
        }
        $stmtReferensi->close();
        $stmtIjin->close();
    }

    // Mode cek membatalkan seluruh penambahan
    if ($HanyaCek) {
        $Conn->rollback();
    } else {
        $Conn->commit();
    }
} catch (Throwable $e) {
    Gagal('Tidak ada data yang disimpan. ' . $e->getMessage());
}

// Tampilkan perbedaan yang sengaja tidak diubah
foreach ($sebelum as $kunci => $lama) {
    if (!isset($daftar[$kunci])) {
        echo "[i] Hanya ada di database: {$lama['kode']}" . PHP_EOL;
    } elseif ($lama['nama'] !== $daftar[$kunci]['nama'] || $lama['kategori'] !== $daftar[$kunci]['kategori']) {
        echo "[i] Nama atau kategori berbeda, tidak diubah: {$lama['kode']}" . PHP_EOL;
    }
}

// Ringkasan hasil
echo ($HanyaCek ? '[CEK] Belum disimpan. Akan ditambahkan: ' : '[OK] Ditambahkan: ') . "{$baru} kode fitur";
echo ($BeriAdmin ? ", {$referensi} izin entitas Admin, {$ijin} izin akun Admin" : '') . '.' . PHP_EOL;
