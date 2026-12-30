<?php
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

    // Validasi sesi, izin khusus export, dan token CSRF sebelum mengambil data
    $KodeIzin  = 'Export Supplier';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiSupplier.php";
    require "../../vendor/autoload.php";

    try {
        // Ambil seluruh kolom supplier
        $kolom = array_keys(KOLOM_SUPPLIER);
        $hasil = $Conn->query("SELECT id_supplier, " . implode(', ', $kolom) . " FROM supplier ORDER BY id_supplier ASC");
        if ($hasil->num_rows === 0) {
            PesanGagal('Belum ada data supplier yang dapat diekspor.');
        }

        // Tulis judul kolom
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Supplier');
        $sheet->fromArray(array_merge(['No', 'ID Supplier'], array_column(KOLOM_SUPPLIER, 0)), null, 'A1');
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);
        $sheet->getStyle('A1:I1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Tulis data sebagai teks agar angka nol di awal tetap ada dan isi sel tidak dijalankan sebagai rumus
        $baris = 2;
        while ($data = $hasil->fetch_assoc()) {
            $sheet->setCellValue('A' . $baris, $baris - 1);
            $sheet->setCellValue('B' . $baris, (int)$data['id_supplier']);
            foreach ($kolom as $i => $nama) {
                $sheet->setCellValueExplicit(chr(67 + $i) . $baris, (string)$data[$nama], DataType::TYPE_STRING);
            }
            $baris++;
        }
        foreach (range('A', 'I') as $huruf) {
            $sheet->getColumnDimension($huruf)->setAutoSize(true);
        }

        // Susun file terlebih dahulu agar kegagalan tidak menghasilkan unduhan rusak
        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $isiFile = ob_get_clean();
    } catch (Throwable $e) {
        PesanErrorServer('Export supplier', $e);
    }

    // Catat log lalu kirim file ke browser
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Supplier', 'Export Supplier');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="Data-Supplier.xlsx"');
    header('Content-Length: ' . strlen($isiFile));
    header('Cache-Control: max-age=0');
    echo $isiFile;
?>
