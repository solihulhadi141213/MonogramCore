<?php
    // Muat pustaka workbook dan helper konversi tanggal Excel.
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

    require '../../vendor/autoload.php';
    include '../../_Config/Connection.php';
    include '../../_Config/GlobalFunction.php';
    include '../../_Config/Session.php';
    date_default_timezone_set('Asia/Jakarta');

    // Ubah tanggal dari serial Excel atau format tanggal umum ke format database.
    function parseTanggalImportAnggota($nilaiTanggal) {
        if ($nilaiTanggal instanceof DateTimeInterface) {
            return $nilaiTanggal->format('Y-m-d');
        }

        if (is_numeric($nilaiTanggal) && (float)$nilaiTanggal > 0 && (float)$nilaiTanggal < 100000) {
            try {
                return ExcelDate::excelToDateTimeObject((float)$nilaiTanggal)->format('Y-m-d');
            } catch (Throwable $error) {
                return null;
            }
        }

        $tanggalTeks = trim((string)$nilaiTanggal);
        if ($tanggalTeks === '') {
            return null;
        }

        // Utamakan format Indonesia untuk tanggal numerik yang ambigu.
        $formatTanggal = [
            'Y-m-d', 'Y/m/d', 'Y.m.d', 'Ymd',
            'd/m/Y', 'd-m-Y', 'd.m.Y',
            'd/m/y', 'd-m-y', 'd.m.y',
            'm/d/Y', 'm-d-Y', 'm.d.Y',
            'm/d/y', 'm-d-y', 'm.d.y',
            'Y-m-d\\TH:i:sP', 'Y-m-d\\TH:i:s\\Z'
        ];
        $formatWaktu = ['', ' H:i', ' H:i:s', '\\TH:i', '\\TH:i:s'];
        foreach ($formatTanggal as $formatDasar) {
            foreach ($formatWaktu as $tambahanWaktu) {
                $tanggalValid = DateTime::createFromFormat('!' . $formatDasar . $tambahanWaktu, $tanggalTeks);
                $statusParse = DateTime::getLastErrors();
                if ($tanggalValid !== false && ($statusParse === false || ($statusParse['warning_count'] === 0 && $statusParse['error_count'] === 0))) {
                    return $tanggalValid->format('Y-m-d');
                }
            }
        }

        // Dukung nama bulan Indonesia dan Inggris, termasuk tanggal bertimestamp.
        $namaBulan = [
            'januari' => 'January', 'februari' => 'February', 'maret' => 'March',
            'april' => 'April', 'mei' => 'May', 'juni' => 'June', 'juli' => 'July',
            'agustus' => 'August', 'september' => 'September', 'oktober' => 'October',
            'november' => 'November', 'desember' => 'December', 'agu' => 'Aug',
            'okt' => 'Oct', 'des' => 'Dec'
        ];
        $tanggalTeks = str_ireplace(array_keys($namaBulan), array_values($namaBulan), $tanggalTeks);
        if (preg_match('/[a-z]/i', $tanggalTeks) && preg_match('/jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec/i', $tanggalTeks)) {
            $timestamp = strtotime($tanggalTeks);
            if ($timestamp !== false) {
                return date('Y-m-d', $timestamp);
            }
        }

        return null;
    }

    // Pastikan sesi, izin import, dan token CSRF valid sebelum membaca file.
    if (empty($SessionIdAkses)) {
        http_response_code(401);
        echo '<div class="alert alert-danger">Sesi akses sudah berakhir. Silakan login ulang.</div>';
        exit;
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Import Member') !== 'Ada') {
        http_response_code(403);
        echo '<div class="alert alert-danger">Maaf anda tidak memiliki ijin melakukan proses ini</div>';
        exit;
    }
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        echo '<div class="alert alert-danger">Token keamanan tidak valid. Muat ulang halaman dan coba kembali.</div>';
        exit;
    }

    // Validasi upload XLSX sebelum workbook dibaca.
    $fileExcel = $_FILES['file_excel'] ?? null;
    if ($fileExcel === null || $fileExcel['error'] === UPLOAD_ERR_NO_FILE) {
        echo '<div class="alert alert-danger">Pilih file template XLSX yang akan diimpor.</div>';
        exit;
    }
    if ($fileExcel['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($fileExcel['tmp_name'])) {
        echo '<div class="alert alert-danger">File gagal diunggah. Silakan coba kembali.</div>';
        exit;
    }

    $ekstensi = strtolower(pathinfo($fileExcel['name'], PATHINFO_EXTENSION));
    $mimeFile = mime_content_type($fileExcel['tmp_name']);
    $mimeDiizinkan = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
        'application/octet-stream'
    ];
    if ($ekstensi !== 'xlsx' || !in_array($mimeFile, $mimeDiizinkan, true)) {
        echo '<div class="alert alert-danger">File harus berupa workbook XLSX yang valid.</div>';
        exit;
    }
    if ((int)$fileExcel['size'] > 10000000) {
        echo '<div class="alert alert-danger">Ukuran file maksimal 10 MB.</div>';
        exit;
    }

    // Baca sheet data dan pastikan header mengikuti template aplikasi.
    try {
        $reader = IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($fileExcel['tmp_name']);
        $sheet = $spreadsheet->getSheetByName('Data Member') ?? $spreadsheet->getActiveSheet();
    } catch (Throwable $error) {
        echo '<div class="alert alert-danger">File XLSX tidak dapat dibaca. Gunakan template import member yang disediakan.</div>';
        exit;
    }

    $headerWajib = ['Tanggal Masuk', 'Nama Member', 'Email', 'Kontak'];
    foreach ($headerWajib as $index => $judul) {
        $kolom = chr(65 + $index);
        $headerAktual = trim((string)$sheet->getCell($kolom . '1')->getFormattedValue());
        if (mb_strtolower($headerAktual, 'UTF-8') !== mb_strtolower($judul, 'UTF-8')) {
            echo '<div class="alert alert-danger">Header template tidak sesuai. Unduh template terbaru dan jangan mengubah nama atau urutan kolom.</div>';
            exit;
        }
    }

    // Muat nilai email dan kontak yang sudah terpakai untuk validasi duplikasi.
    $emailTerpakai = [];
    $kontakTerpakai = [];
    $stmtExisting = $Conn->prepare("SELECT email, kontak FROM anggota");
    if ($stmtExisting === false || !$stmtExisting->execute()) {
        if ($stmtExisting !== false) {
            $stmtExisting->close();
        }
        echo '<div class="alert alert-danger">Gagal memeriksa data member yang sudah ada.</div>';
        exit;
    }
    $existingResult = $stmtExisting->get_result();
    while ($existing = $existingResult->fetch_assoc()) {
        $existingEmail = strtolower(trim((string)($existing['email'] ?? '')));
        $existingKontak = trim((string)($existing['kontak'] ?? ''));
        if ($existingEmail !== '') {
            $emailTerpakai[$existingEmail] = true;
        }
        if ($existingKontak !== '') {
            $kontakTerpakai[$existingKontak] = true;
        }
    }
    $stmtExisting->close();

    // Validasi setiap baris; baris kosong dan data duplikat dilewati.
    $barisSiapSimpan = [];
    $catatanBaris = [];
    $barisTerakhir = $sheet->getHighestDataRow();
    for ($nomorBaris = 2; $nomorBaris <= $barisTerakhir; $nomorBaris++) {
        $nilaiBaris = [];
        for ($indexKolom = 0; $indexKolom < 4; $indexKolom++) {
            $kolom = chr(65 + $indexKolom);
            $nilaiBaris[$kolom] = $sheet->getCell($kolom . $nomorBaris)->getValue();
        }

        $barisKosong = true;
        foreach ($nilaiBaris as $nilai) {
            if ($nilai !== null && trim((string)$nilai) !== '') {
                $barisKosong = false;
                break;
            }
        }
        if ($barisKosong) {
            continue;
        }

        // Terima tanggal Excel asli dan berbagai format teks yang umum.
        $selTanggal = $sheet->getCell('A' . $nomorBaris);
        $tanggalMasuk = parseTanggalImportAnggota($selTanggal->getValue());

        $namaMember = trim((string)($nilaiBaris['B'] ?? ''));
        $emailMember = trim((string)($nilaiBaris['C'] ?? ''));
        $kontakMember = trim((string)($nilaiBaris['D'] ?? ''));
        $errorBaris = [];

        if ($tanggalMasuk === null) {
            $errorBaris[] = 'Format Tanggal Masuk tidak dikenali atau tanggal tidak valid';
        }
        if ($namaMember === '' || mb_strlen($namaMember, 'UTF-8') > 255) {
            $errorBaris[] = 'Nama Member wajib diisi dan maksimal 255 karakter';
        }
        if ($emailMember !== '' && (mb_strlen($emailMember, 'UTF-8') > 255 || !filter_var($emailMember, FILTER_VALIDATE_EMAIL))) {
            $errorBaris[] = 'Format Email tidak valid';
        }
        if ($kontakMember !== '' && (strlen($kontakMember) > 20 || !preg_match('/^[0-9+\-\s]*$/', $kontakMember))) {
            $errorBaris[] = 'Kontak maksimal 20 karakter dan hanya berisi angka, spasi, tanda tambah, atau tanda hubung';
        }

        $emailNormal = strtolower($emailMember);
        if ($emailMember !== '' && isset($emailTerpakai[$emailNormal])) {
            $errorBaris[] = 'Email sudah digunakan';
        }
        if ($kontakMember !== '' && isset($kontakTerpakai[$kontakMember])) {
            $errorBaris[] = 'Kontak sudah digunakan';
        }

        if (!empty($errorBaris)) {
            $catatanBaris[] = [
                'nomor' => $nomorBaris,
                'pesan' => implode('; ', $errorBaris)
            ];
            continue;
        }

        $barisSiapSimpan[] = [
            'tanggal_masuk' => $tanggalMasuk,
            'nama' => $namaMember,
            'email' => $emailMember,
            'kontak' => $kontakMember
        ];
        if ($emailMember !== '') {
            $emailTerpakai[$emailNormal] = true;
        }
        if ($kontakMember !== '') {
            $kontakTerpakai[$kontakMember] = true;
        }
    }

    if (empty($barisSiapSimpan)) {
        echo '<div class="alert alert-warning">Tidak ada baris valid untuk diimpor. Periksa tanggal, nama, email, kontak, dan duplikasi.</div>';
    } else {
        // Simpan seluruh baris valid dalam satu transaksi.
        $stmtInsert = $Conn->prepare("INSERT INTO anggota (tanggal_masuk, nama, email, kontak, foto, status) VALUES (?, ?, ?, ?, NULL, 'Aktif')");
        if ($stmtInsert === false || !$Conn->begin_transaction()) {
            if ($stmtInsert !== false) {
                $stmtInsert->close();
            }
            echo '<div class="alert alert-danger">Gagal menyiapkan proses penyimpanan data member.</div>';
            exit;
        }

        $jumlahTersimpan = 0;
        $gagalSimpan = false;
        foreach ($barisSiapSimpan as $baris) {
            $tanggalMasuk = $baris['tanggal_masuk'];
            $namaMember = $baris['nama'];
            $emailParam = ($baris['email'] !== '') ? $baris['email'] : null;
            $kontakParam = ($baris['kontak'] !== '') ? $baris['kontak'] : null;
            $stmtInsert->bind_param('ssss', $tanggalMasuk, $namaMember, $emailParam, $kontakParam);
            if (!$stmtInsert->execute()) {
                $gagalSimpan = true;
                break;
            }
            $jumlahTersimpan++;
        }
        $stmtInsert->close();

        if ($gagalSimpan) {
            $Conn->rollback();
            echo '<div class="alert alert-danger">Penyimpanan gagal. Tidak ada data dari proses ini yang disimpan.</div>';
            exit;
        }
        if (!$Conn->commit()) {
            $Conn->rollback();
            echo '<div class="alert alert-danger">Penyimpanan gagal. Tidak ada data dari proses ini yang disimpan.</div>';
            exit;
        }
        addLog($Conn, $SessionIdAkses, date('Y-m-d H:i:s'), 'Member', 'Import Member');

        echo '<div class="alert alert-success">Berhasil menyimpan ' . $jumlahTersimpan . ' data member. Status seluruh data baru ditetapkan Aktif.</div>';
    }

    // Tampilkan detail baris yang dilewati agar dapat diperbaiki di file sumber.
    if (!empty($catatanBaris)) {
        echo '<div class="alert alert-warning mb-0"><strong>Baris yang dilewati:</strong><ul class="mb-0 mt-2">';
        foreach ($catatanBaris as $catatan) {
            echo '<li>Baris ' . (int)$catatan['nomor'] . ': ' . htmlspecialchars($catatan['pesan'], ENT_QUOTES, 'UTF-8') . '</li>';
        }
        echo '</ul></div>';
    }
?>
