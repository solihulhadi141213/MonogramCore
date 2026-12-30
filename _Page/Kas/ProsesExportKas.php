<?php
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

    // Validasi sesi, izin khusus export, dan token CSRF sebelum mengambil data
    $KodeIzin  = 'Export Kas';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    require "../../vendor/autoload.php";

    try {
        // Ambil seluruh kolom kas
        $hasil = $Conn->query("SELECT id_kas, nama_kas, rekening_bank, rekening_no, rekening_an FROM kas ORDER BY id_kas ASC");
        if ($hasil->num_rows === 0) {
            PesanGagal('Belum ada data kas yang dapat diekspor.');
        }

        // Tulis judul kolom
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Kas');
        $sheet->fromArray(['No', 'ID Kas', 'Nama Kas', 'Nama Bank', 'Nomor Rekening', 'Atas Nama Rekening'], null, 'A1');
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);
        $sheet->getStyle('A1:F1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Tulis data sebagai teks agar isi sel tidak dijalankan sebagai rumus; nomor rekening tetap disensor
        $baris = 2;
        while ($data = $hasil->fetch_assoc()) {
            $sheet->setCellValue('A' . $baris, $baris - 1);
            $sheet->setCellValue('B' . $baris, (int)$data['id_kas']);
            $data['rekening_no'] = trim((string)$data['rekening_no']) === '' ? '' : SensorNomor($data['rekening_no']);
            foreach (['nama_kas', 'rekening_bank', 'rekening_no', 'rekening_an'] as $i => $kolom) {
                $sheet->setCellValueExplicit(chr(67 + $i) . $baris, (string)$data[$kolom], DataType::TYPE_STRING);
            }
            $baris++;
        }
        foreach (range('A', 'F') as $huruf) {
            $sheet->getColumnDimension($huruf)->setAutoSize(true);
        }

        // Susun file terlebih dahulu agar kegagalan tidak menghasilkan unduhan rusak
        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $isiFile = ob_get_clean();
    } catch (Throwable $e) {
        PesanErrorServer('Export kas', $e);
    }

    // Catat log lalu kirim file ke browser
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Kas', 'Export Kas');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="Data-Kas.xlsx"');
    header('Content-Length: ' . strlen($isiFile));
    header('Cache-Control: max-age=0');
    echo $isiFile;
?>
