<?php
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;

    // Validasi sesi, izin khusus export, dan token CSRF sebelum mengambil data
    $KodeIzin  = 'Export Stok Opname';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "../Barang/_FungsiExcel.php";
    include "_FungsiStokOpname.php";
    $DataSesi = AmbilSesiWajib($Conn);

    // Harga pokok dan jumlah hanya disertakan untuk pengguna yang berizin
    $Kolom = ['kode_barang' => 'Kode Barang', 'nama_barang' => 'Nama Barang', 'satuan_barang' => 'Satuan', 'harga' => 'Harga Pokok', 'stok_awal' => 'Stock Awal', 'stok_akhir' => 'Stock Akhir', 'stok_gap' => 'Selisih', 'jumlah' => 'Jumlah (Rp)', 'keterangan' => 'Keterangan'];
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') !== 'Ada') {
        unset($Kolom['harga'], $Kolom['jumlah']);
    }
    $KolomAngka = ['harga', 'stok_awal', 'stok_akhir', 'stok_gap', 'jumlah'];

    try {
        $hasil = $Conn->query("SELECT t.* FROM " . SumberRincian($DataSesi['id_stok_opename']) . " t WHERE t.id_stok_opename_barang IS NOT NULL ORDER BY t.nama_barang ASC, t.id_barang ASC");
        if ($hasil->num_rows === 0) {
            PesanGagal('Belum ada barang yang dihitung pada sesi ini.');
        }

        // Tulis judul kolom
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rincian Stok Opname');
        $sheet->fromArray(array_merge(['No'], array_values($Kolom)), null, 'A1');
        $sheet->getStyle('1:1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        // Teks ditulis eksplisit agar angka nol di awal tetap ada dan isi sel tidak dijalankan sebagai rumus
        $baris = 2;
        while ($data = $hasil->fetch_assoc()) {
            $sheet->setCellValue([1, $baris], $baris - 1);
            $nomor = 2;
            foreach (array_keys($Kolom) as $nama) {
                $angka = in_array($nama, $KolomAngka, true);
                $sheet->setCellValueExplicit([$nomor++, $baris], $angka ? (float)$data[$nama] : (string)$data[$nama], $angka ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            }
            $baris++;
        }
        // Lebar kolom ditetapkan langsung karena penghitungan otomatis lambat untuk ribuan baris
        $LebarKolom = ['nama_barang' => 40, 'keterangan' => 40, 'kode_barang' => 20];
        $nomor = 2;
        foreach (array_keys($Kolom) as $nama) {
            if (in_array($nama, $KolomAngka, true)) {
                $sheet->getStyle([$nomor, 2, $nomor, $baris - 1])->getNumberFormat()->setFormatCode('#,##0.##');
            }
            $sheet->getColumnDimensionByColumn($nomor++)->setWidth($LebarKolom[$nama] ?? 15);
        }
        $isiFile = SusunExcel($spreadsheet);
    } catch (Throwable $e) {
        PesanErrorServer('Export rincian stok opname', $e);
    }

    // Catat log lalu kirim file ke browser
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Stok Opname', 'Export Rincian Stok Opname');
    KirimExcel($isiFile, 'Stok-Opname-' . $DataSesi['tanggal'] . '.xlsx');
?>
