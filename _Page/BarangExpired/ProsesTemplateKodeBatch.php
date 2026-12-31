<?php
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\Shared\Date;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;

    // Membuat template import kode batch beserta format tanggalnya
    $KodeIzin  = 'Import Kode Batch';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "../Barang/_FungsiExcel.php";
    include "_FungsiKodeBatch.php";
    include "_KolomImport.php";

    try {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Kode Batch');

        // Kode dan no batch diformat sebagai teks agar angka nol di awal tidak hilang saat diketik
        $sheet->getStyle('A:B')->getNumberFormat()->setFormatCode('@');
        $sheet->getStyle('C:D')->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $nomor = 1;
        foreach (KOLOM_IMPORT_BATCH as $nama => [$judul, $contoh]) {
            $sheet->setCellValueExplicit([$nomor, 1], $judul, DataType::TYPE_STRING);
            foreach ($contoh as $i => $isi) {
                if (str_ends_with($nama, '_date')) {
                    $isi = Date::stringToExcel($isi);
                }
                $sheet->setCellValueExplicit([$nomor, $i + 2], $isi, is_string($isi) ? DataType::TYPE_STRING : DataType::TYPE_NUMERIC);
            }
            $sheet->getColumnDimensionByColumn($nomor)->setWidth(18);
            $nomor++;
        }
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        $isiFile = SusunExcel($spreadsheet);
    } catch (Throwable $e) {
        PesanErrorServer('Template import kode batch', $e);
    }
    KirimExcel($isiFile, 'Template-Kode-Batch.xlsx');
?>
