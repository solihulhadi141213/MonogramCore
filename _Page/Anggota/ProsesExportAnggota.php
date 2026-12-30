<?php
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

    include '../../vendor/autoload.php';
    if (!class_exists(Spreadsheet::class)) {
        http_response_code(500);
        echo 'Library spreadsheet tidak tersedia.';
        exit;
    }
    include '../../_Config/Connection.php';
    include '../../_Config/GlobalFunction.php';
    include '../../_Config/Session.php';
    date_default_timezone_set('Asia/Jakarta');

    // Pastikan sesi, izin export, dan token CSRF valid sebelum mengambil data.
    if (empty($SessionIdAkses)) {
        http_response_code(401);
        echo 'Sesi akses sudah berakhir. Silakan login ulang.';
        exit;
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Export Member') !== 'Ada') {
        http_response_code(403);
        echo 'Maaf anda tidak memiliki ijin melakukan proses ini';
        exit;
    }
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        echo 'Token keamanan tidak valid. Muat ulang halaman dan coba kembali.';
        exit;
    }

    // Ambil atribut yang tersedia pada tabel anggota dengan prepared statement.
    $stmt = $Conn->prepare("SELECT id_anggota, tanggal_masuk, nama, email, kontak, foto, status FROM anggota ORDER BY id_anggota ASC");
    if ($stmt === false || !$stmt->execute()) {
        if ($stmt !== false) {
            $stmt->close();
        }
        http_response_code(500);
        echo 'Gagal mengambil data member untuk ekspor.';
        exit;
    }

    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        $stmt->close();
        echo 'Data member tidak ada.';
        exit;
    }

    // Siapkan workbook dan judul kolom yang sesuai dengan atribut tabel.
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Data Member');
    $headers = ['No', 'ID Member', 'Tanggal Masuk', 'Nama Member', 'Email', 'Kontak', 'Foto', 'Status'];
    foreach ($headers as $index => $header) {
        $column = chr(65 + $index);
        $sheet->setCellValue($column . '1', $header);
    }

    $sheet->getStyle('A1:H1')->getFont()->setBold(true);
    $sheet->getStyle('A1:H1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // Tulis data sebagai teks agar input member tidak dieksekusi sebagai formula spreadsheet.
    $rowNumber = 2;
    $number = 1;
    while ($data = $result->fetch_assoc()) {
        $sheet->setCellValue('A' . $rowNumber, $number);
        $sheet->setCellValue('B' . $rowNumber, (int)$data['id_anggota']);
        $sheet->setCellValueExplicit('C' . $rowNumber, (string)$data['tanggal_masuk'], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('D' . $rowNumber, (string)$data['nama'], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('E' . $rowNumber, (string)($data['email'] ?? ''), DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('F' . $rowNumber, (string)($data['kontak'] ?? ''), DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('G' . $rowNumber, (string)($data['foto'] ?? ''), DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('H' . $rowNumber, (string)$data['status'], DataType::TYPE_STRING);
        $rowNumber++;
        $number++;
    }
    $stmt->close();

    foreach (range('A', 'H') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }

    // Kirim file XLSX ke browser dan catat ekspor yang berhasil.
    $writer = new Xlsx($spreadsheet);
    $filename = 'Data-Member.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    $writer->save('php://output');
    addLog($Conn, $SessionIdAkses, date('Y-m-d H:i:s'), 'Member', 'Export Member');
?>
