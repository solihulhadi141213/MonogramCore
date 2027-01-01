<?php
    include '../../vendor/autoload.php';
    if (!class_exists('PhpOffice\PhpSpreadsheet\Spreadsheet')) {
        die('Autoloader tidak berfungsi dengan benar. Kelas PhpOffice\PhpSpreadsheet\Spreadsheet tidak ditemukan.');
    }

    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;

    // Koneksi ke database
    include "_ValidasiRiwayat.php";

    // Ambil parameter dari POST
    $id_supplier = $_POST['id_supplier'] ?? '';
    $periode_awal = $_POST['periode_awal'] ?? '';
    $periode_akhir = $_POST['periode_akhir'] ?? '';

    if (!$id_supplier || !$periode_awal || !$periode_akhir) {
        http_response_code(422);
        echo "Parameter tidak lengkap!";
        exit;
    }

    // Ambil nama supplier
    $querySupplier = mysqli_query($Conn, "SELECT nama_supplier FROM supplier WHERE id_supplier = '$id_supplier'");
    $supplier = mysqli_fetch_assoc($querySupplier);
    $nama_supplier = $supplier['nama_supplier'] ?? 'Tidak Diketahui';

    // Ubah periode lokal pengguna menjadi rentang UTC lalu ambil data transaksi
    $awal_utc  = LokalKeUtc($periode_awal);
    $akhir_utc = LokalKeUtc(date('Y-m-d', strtotime($periode_akhir . ' +1 day')));
    $queryTransaksi = "SELECT datetime_transaksi, kode_transaksi, kategori_transaksi, jumlah, pembayaran, selisih, status
                    FROM transaksi
                    WHERE id_supplier = '$id_supplier' 
                    AND datetime_transaksi >= '$awal_utc' AND datetime_transaksi < '$akhir_utc'
                    ORDER BY datetime_transaksi ASC";
    $resultTransaksi = mysqli_query($Conn, $queryTransaksi);
    $jumlahData = mysqli_num_rows($resultTransaksi);

    if ($jumlahData == 0) {
        http_response_code(404);
        echo "Tidak ada data transaksi untuk periode ini.";
        exit;
    }

    // Membuat Spreadsheet
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // Judul
    $judul = "RIWAYAT TRANSAKSI SUPPLIER $nama_supplier";
    $sheet->setCellValue('A1', $judul);
    $sheet->mergeCells('A1:H1');
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
    $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // Header Kolom
    $headers = ['No', 'Tanggal', 'Kode', 'Kategori', 'Jumlah', 'Dibayar', 'Sisa', 'Status'];

    foreach ($headers as $urutan => $header) {
        $sheet->setCellValue(chr(65 + $urutan) . '3', $header);
    }

    // Mengatur gaya header
    $sheet->getStyle('A3:H3')->getFont()->setBold(true);
    $sheet->getStyle('A3:H3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // Isi Data
    $row = 4;
    $no = 1;

    while ($data = mysqli_fetch_assoc($resultTransaksi)) {
        $sheet->setCellValueExplicit('A' . $row, $no, DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('B' . $row, UtcKeLokal($data['datetime_transaksi'], 'd-m-Y'), DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('C' . $row, $data['kode_transaksi'], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('D' . $row, $data['kategori_transaksi'], DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('E' . $row, (float)$data['jumlah'], DataType::TYPE_NUMERIC);
        $sheet->setCellValueExplicit('F' . $row, (float)$data['pembayaran'], DataType::TYPE_NUMERIC);
        $sheet->setCellValueExplicit('G' . $row, (float)$data['selisih'], DataType::TYPE_NUMERIC);
        $sheet->setCellValueExplicit('H' . $row, $data['status'], DataType::TYPE_STRING);

        $row++;
        $no++;
    }

    // Auto-width untuk kolom
    foreach (range('A', 'H') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // Menyimpan file ke output
    $filename = NamaFileSupplier('Riwayat Transaksi Supplier ' . $nama_supplier);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
?>
