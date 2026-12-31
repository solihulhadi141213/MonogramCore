<?php
    use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;

    // Membuat template import dengan kolom harga jual sesuai kategori harga saat ini
    $KodeIzin  = 'Import Barang';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiBarang.php";
    include "_FungsiExcel.php";
    include "_KolomImport.php";

    try {
        // Tulis judul dan contoh; teks ditulis eksplisit agar tidak dijalankan sebagai rumus
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Barang');
        $nomor = 1;
        foreach (KOLOM_IMPORT_BARANG as [$judul, $contoh]) {
            $sheet->setCellValueExplicit([$nomor, 1], $judul, DataType::TYPE_STRING);
            foreach ($contoh as $i => $isi) {
                $sheet->setCellValueExplicit([$nomor, $i + 2], $isi, is_int($isi) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            }
            $nomor++;
        }
        foreach (HargaPerKategori($Conn) as $kategori) {
            $sheet->setCellValueExplicit([$nomor, 1], AWALAN_KOLOM_HARGA . $kategori['kategori_harga'], DataType::TYPE_STRING);
            foreach ([225000, 135000, 25000] as $i => $isi) {
                $sheet->setCellValueExplicit([$nomor, $i + 2], $isi, DataType::TYPE_NUMERIC);
            }
            $nomor++;
        }

        // Kode barang diformat sebagai teks agar angka nol di awal tidak hilang saat diketik
        $kolomAkhir = Coordinate::stringFromColumnIndex($nomor - 1);
        $sheet->getStyle('A:A')->getNumberFormat()->setFormatCode('@');
        $sheet->getStyle('A1:' . $kolomAkhir . '1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        for ($i = 1; $i < $nomor; $i++) {
            $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
        }
        $isiFile = SusunExcel($spreadsheet);
    } catch (Throwable $e) {
        PesanErrorServer('Template import barang', $e);
    }
    KirimExcel($isiFile, 'Template-Barang.xlsx');
?>
