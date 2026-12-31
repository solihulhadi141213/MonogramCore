<?php
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\Shared\Date;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;

    // Validasi sesi, izin khusus export, dan token CSRF sebelum mengambil data
    $KodeIzin  = 'Export Kode Batch';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "../Barang/_FungsiExcel.php";
    include "_FungsiKodeBatch.php";

    try {
        $hasil = $Conn->query("SELECT t.kode_barang, t.nama_barang, t.no_batch, t.qty_batch, t.satuan_barang, t.expired_date, t.reminder_date, t.status FROM " . SUMBER_BATCH . " t ORDER BY t.expired_date ASC, t.id_barang_bacth ASC");
        if ($hasil->num_rows === 0) {
            PesanGagal('Belum ada data kode batch yang dapat diekspor.');
        }

        // Tulis judul kolom
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Kode Batch');
        $sheet->fromArray(['No', 'Kode Barang', 'Nama Barang', 'No Batch', 'QTY', 'Satuan', 'Expired Date', 'Reminder Date', 'Status'], null, 'A1');
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        // Teks ditulis eksplisit agar angka nol di awal tetap ada dan isi sel tidak dijalankan sebagai rumus
        $baris = 2;
        while ($data = $hasil->fetch_assoc()) {
            $sheet->setCellValue([1, $baris], $baris - 1);
            $nomor = 2;
            foreach ($data as $nama => $isi) {
                if ($nama === 'qty_batch') {
                    $isi = (float)$isi;
                } elseif (str_ends_with($nama, '_date')) {
                    $isi = Date::stringToExcel($isi);
                }
                $sheet->setCellValueExplicit([$nomor++, $baris], $isi, is_string($isi) ? DataType::TYPE_STRING : DataType::TYPE_NUMERIC);
            }
            $baris++;
        }
        $sheet->getStyle('E2:E' . ($baris - 1))->getNumberFormat()->setFormatCode('#,##0.##');
        $sheet->getStyle('G2:H' . ($baris - 1))->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        foreach (range('B', 'I') as $huruf) {
            $sheet->getColumnDimension($huruf)->setAutoSize(true);
        }
        $isiFile = SusunExcel($spreadsheet);
    } catch (Throwable $e) {
        PesanErrorServer('Export kode batch', $e);
    }

    // Catat log lalu kirim file ke browser
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Kode Batch', 'Export Kode Batch');
    KirimExcel($isiFile, 'Data-Kode-Batch.xlsx');
?>
