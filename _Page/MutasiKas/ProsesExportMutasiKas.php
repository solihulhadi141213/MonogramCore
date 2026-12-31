<?php
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\Shared\Date;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;

    // Validasi sesi, izin khusus export, dan token CSRF sebelum mengambil data
    $KodeIzin  = 'Export Mutasi Kas';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiMutasiKas.php";
    include "../Barang/_FungsiExcel.php";

    // Susunan kolom: [judul, lebar]; tanggal ditulis dalam zona waktu pengguna
    $zona  = WaktuLokal('T');
    $Kolom = [
        'kode_transaksi' => ['Kode', 22], 'kategori_transaksi' => ['Kategori', 14], 'datetime_transaksi' => ["Tanggal ({$zona})", 20],
        'nama_kas_asal' => ['Kas Asal', 24], 'nama_kas_tujuan' => ['Kas Tujuan', 24], 'jumlah' => ['Nominal (Rp)', 18], 'biaya' => ['Biaya (Rp)', 14],
        'metode' => ['Metode', 12], 'CreateByName' => ['Dibuat Oleh', 24], 'CreateAt' => ["Dibuat Pada ({$zona})", 24]
    ];
    $Format = ['datetime_transaksi' => 'dd/mm/yyyy hh:mm', 'CreateAt' => 'dd/mm/yyyy hh:mm', 'jumlah' => '#,##0', 'biaya' => '#,##0'];

    try {
        $hasil = $Conn->query("SELECT t.* " . QueryExportMutasi($Conn));
        if ($hasil->num_rows === 0) {
            PesanGagal('Tidak ada mutasi kas yang sesuai dengan filter.');
        }

        // Tulis judul kolom
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Mutasi Kas');
        $sheet->fromArray(array_merge(['No'], array_column($Kolom, 0)), null, 'A1');
        $sheet->getStyle('1:1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        // Teks ditulis eksplisit agar isi sel tidak dijalankan sebagai rumus
        $baris = 2;
        while ($data = $hasil->fetch_assoc()) {
            $sheet->setCellValue([1, $baris], $baris - 1);
            $nomor = 2;
            foreach (array_keys($Kolom) as $nama) {
                if ($nama === 'datetime_transaksi' || $nama === 'CreateAt') {
                    $nilai = Date::stringToExcel(UtcKeLokal($data[$nama], 'Y-m-d H:i:s'));
                } else {
                    $nilai = isset($Format[$nama]) ? (float)$data[$nama] : (string)$data[$nama];
                }
                $sheet->setCellValueExplicit([$nomor++, $baris], $nilai, isset($Format[$nama]) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            }
            $baris++;
        }

        // Atur lebar dan format kolom
        $nomor = 2;
        foreach ($Kolom as $nama => [, $lebar]) {
            if (isset($Format[$nama])) {
                $sheet->getStyle([$nomor, 2, $nomor, $baris - 1])->getNumberFormat()->setFormatCode($Format[$nama]);
            }
            $sheet->getColumnDimensionByColumn($nomor++)->setWidth($lebar);
        }
        $isiFile = SusunExcel($spreadsheet);
    } catch (Throwable $e) {
        PesanErrorServer('Export mutasi kas', $e);
    }

    // Catat log lalu kirim file ke browser
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Mutasi Kas', 'Export Mutasi Kas');
    KirimExcel($isiFile, 'Mutasi-Kas-' . WaktuLokal('Y-m-d') . '.xlsx');
?>
