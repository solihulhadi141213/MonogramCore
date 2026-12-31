<?php
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;

    // Membuat template import berisi barang yang belum dihitung pada sesi
    $KodeIzin  = 'Edit Stok Opname';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "../Barang/_FungsiExcel.php";
    include "_FungsiStokOpname.php";
    $DataSesi = AmbilSesiWajib($Conn);
    WajibSesiBerjalan($DataSesi);

    try {
        $hasil = $Conn->query("SELECT t.kode_barang, t.nama_barang, t.satuan_barang FROM " . SumberRincian($DataSesi['id_stok_opename']) . " t WHERE t.id_stok_opename_barang IS NULL ORDER BY t.nama_barang ASC, t.id_barang ASC LIMIT " . BATAS_BARIS_IMPORT);
        if ($hasil->num_rows === 0) {
            PesanGagal('Semua barang sudah dihitung pada sesi ini.');
        }
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Hasil Hitung');

        // Kode diformat sebagai teks agar angka nol di awal tidak hilang saat diketik
        $sheet->getStyle('A:A')->getNumberFormat()->setFormatCode('@');
        $sheet->fromArray(KOLOM_IMPORT_HITUNG, null, 'A1');
        $baris = 2;
        while ($data = $hasil->fetch_row()) {
            foreach ($data as $i => $isi) {
                $sheet->setCellValueExplicit([$i + 1, $baris], (string)$isi, DataType::TYPE_STRING);
            }
            $baris++;
        }
        foreach ([20, 40, 12, 14, 40] as $i => $lebar) {
            $sheet->getColumnDimensionByColumn($i + 1)->setWidth($lebar);
        }
        $sheet->getStyle('A1:E1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        $isiFile = SusunExcel($spreadsheet);
    } catch (Throwable $e) {
        PesanErrorServer('Template import hasil hitung', $e);
    }
    KirimExcel($isiFile, 'Hasil-Hitung-' . $DataSesi['tanggal'] . '.xlsx');
?>
