<?php
    use PhpOffice\PhpSpreadsheet\Spreadsheet;

    // Validasi sesi, izin, dan token CSRF, lalu ekspor rincian barang satu supplier ke Excel
    $WajibCsrf = true;
    include "_ValidasiRiwayat.php";
    include "../Barang/_FungsiExcel.php";
    $DataSupplier = AmbilBaris($Conn, 'supplier', 'id_supplier', $_POST['id_supplier']);
    if (empty($DataSupplier)) {
        PesanGagal('Data supplier tidak ditemukan.');
    }

    // Periode boleh dikosongkan; tanggal lokal pengguna diubah menjadi rentang UTC
    $syarat    = "t.id_supplier = ?";
    $tipe      = "i";
    $parameter = [(int)$_POST['id_supplier']];
    foreach (['periode_transaksi_1' => ['>=', 0], 'periode_transaksi_2' => ['<', 1]] as $nama => [$operator, $batas]) {
        $rentang = isset($_POST[$nama]) ? RentangUtc($_POST[$nama]) : null;
        if ($rentang !== null) {
            $syarat     .= " AND t.datetime_transaksi {$operator} ?";
            $tipe       .= "s";
            $parameter[] = $rentang[$batas];
        }
    }

    try {
        $stmt = $Conn->prepare("SELECT t.kode_transaksi, t.kategori_transaksi, t.datetime_transaksi, t.nomor_faktur, r.*, r.total + r.ppn_rp AS jumlah, b.no_batch
            FROM transaksi t
            JOIN transaksi_rincian r ON r.id_transaksi = t.id_transaksi
            LEFT JOIN barang_bacth b ON b.id_barang_bacth = r.id_barang_bacth
            WHERE {$syarat} ORDER BY t.datetime_transaksi ASC, r.id_transaksi_rincian ASC");
        $stmt->bind_param($tipe, ...$parameter);
        $stmt->execute();
        $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        if (empty($daftar)) {
            PesanGagal('Tidak ada rincian barang dari supplier ini pada periode tersebut.');
        }

        // Tanggal dan jam ditulis dalam zona waktu pengguna
        foreach ($daftar as $i => $data) {
            $daftar[$i]['datetime_transaksi'] = UtcKeLokal($data['datetime_transaksi'], 'Y-m-d H:i:s');
        }
        $judul       = 'Riwayat Barang Supplier ' . $DataSupplier['nama_supplier'];
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->setCellValueExplicit('A1', $judul, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $spreadsheet->getActiveSheet()->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        TulisSheet($spreadsheet->getActiveSheet(), 'Rincian', [
            'kode_transaksi' => ['Kode', 22, ''], 'kategori_transaksi' => ['Kategori', 18, ''], 'datetime_transaksi' => ['Tanggal (' . WaktuLokal('T') . ')', 20, 'dd/mm/yyyy hh:mm'],
            'nomor_faktur' => ['Nomor Faktur', 22, ''], 'kode_barang' => ['Kode Barang', 20, ''], 'nama_barang' => ['Nama Barang', 36, ''], 'no_batch' => ['No Batch', 18, ''],
            'harga' => ['Harga (Rp)', 18, '#,##0'], 'qty' => ['QTY', 12, 'General'], 'satuan' => ['Satuan', 12, ''], 'sub_total' => ['Subtotal (Rp)', 18, '#,##0'],
            'diskon_rp' => ['Diskon (Rp)', 18, '#,##0'], 'ppn_rp' => ['PPN (Rp)', 16, '#,##0'], 'jumlah' => ['Jumlah (Rp)', 18, '#,##0']
        ], $daftar, 3);
        $isiFile = SusunExcel($spreadsheet);
    } catch (Throwable $e) {
        PesanErrorServer('Export rincian supplier', $e);
    }

    // Catat log lalu kirim file ke browser
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Supplier', 'Export Riwayat Rincian Supplier');
    KirimExcel($isiFile, NamaFileSupplier($judul));
?>