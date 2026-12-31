<?php
    use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;

    // Validasi sesi, izin khusus export, dan token CSRF sebelum mengambil data
    $KodeIzin  = 'Export Barang';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiBarang.php";
    include "_FungsiExcel.php";

    // Setiap kolom berisi [judul, true jika angka]; harga pokok hanya untuk pengguna yang berizin
    $kolom = [
        'kode_barang'      => ['Kode', false],
        'nama_barang'      => ['Nama Barang', false],
        'kategori_barang'  => ['Kategori', false],
        'deskripsi_barang' => ['Deskripsi', false],
        'harga_beli'       => ['Harga Pokok', true],
        'stok_barang'      => ['Stok', true],
        'stok_minimum'     => ['Stok Minimum', true],
        'satuan_barang'    => ['Satuan', false]
    ];
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') !== 'Ada') {
        unset($kolom['harga_beli']);
    }

    try {
        $hasil = $Conn->query("SELECT " . implode(', ', array_keys($kolom)) . " FROM barang ORDER BY nama_barang ASC, id_barang ASC");
        if ($hasil->num_rows === 0) {
            PesanGagal('Belum ada data barang yang dapat diekspor.');
        }

        // Tulis judul kolom
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Barang');
        $sheet->fromArray(array_merge(['No'], array_column($kolom, 0)), null, 'A1');
        $kolomAkhir = Coordinate::stringFromColumnIndex(count($kolom) + 1);
        $sheet->getStyle('A1:' . $kolomAkhir . '1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        // Teks ditulis eksplisit agar angka nol di awal tetap ada dan isi sel tidak dijalankan sebagai rumus
        $baris = 2;
        while ($data = $hasil->fetch_assoc()) {
            $sheet->setCellValue([1, $baris], $baris - 1);
            $nomor = 2;
            foreach ($kolom as $nama => [, $angka]) {
                if ($data[$nama] !== null) {
                    $sheet->setCellValueExplicit([$nomor, $baris], $angka ? (float)$data[$nama] : $data[$nama], $angka ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                }
                $nomor++;
            }
            $baris++;
        }
        $nomor = 2;
        foreach ($kolom as $nama => [, $angka]) {
            if ($angka) {
                $huruf = Coordinate::stringFromColumnIndex($nomor);
                $sheet->getStyle($huruf . '2:' . $huruf . ($baris - 1))->getNumberFormat()->setFormatCode('#,##0.##');
            }
            // Deskripsi dapat sangat panjang sehingga lebarnya dibatasi
            $nama === 'deskripsi_barang' ? $sheet->getColumnDimensionByColumn($nomor)->setWidth(40) : $sheet->getColumnDimensionByColumn($nomor)->setAutoSize(true);
            $nomor++;
        }
        $isiFile = SusunExcel($spreadsheet);
    } catch (Throwable $e) {
        PesanErrorServer('Export barang', $e);
    }

    // Catat log lalu kirim file ke browser
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Barang', 'Export Barang');
    KirimExcel($isiFile, 'Data-Barang.xlsx');
?>
