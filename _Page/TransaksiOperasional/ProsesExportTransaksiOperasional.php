<?php
    use PhpOffice\PhpSpreadsheet\Spreadsheet;

    // Validasi sesi, izin khusus export, dan token CSRF sebelum mengambil data
    $KodeIzin  = 'Export Transaksi Operasional';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    include "../Barang/_FungsiExcel.php";

    // Susunan kolom kedua sheet; tanggal dan jam ditulis dalam zona waktu pengguna
    $zona           = WaktuLokal('T');
    $KolomTransaksi = [
        'kode_transaksi' => ['Kode', 22, ''], 'datetime_transaksi' => ["Tanggal ({$zona})", 20, 'dd/mm/yyyy hh:mm'],
        'nama_biaya_operasional' => ['Biaya Operasional', 28, ''], 'nama_supplier' => ['Supplier / Vendor', 28, ''],
        'jumlah' => ['Total (Rp)', 18, '#,##0'], 'pembayaran' => ['Dibayar (Rp)', 18, '#,##0'], 'selisih' => ['Sisa Utang (Rp)', 18, '#,##0'],
        'cash' => ['Uang Diserahkan (Rp)', 22, '#,##0'], 'kembalian' => ['Kembalian (Rp)', 18, '#,##0'], 'status' => ['Status', 10, ''],
        'tanggal_tempo' => ['Tanggal Tempo', 16, 'dd/mm/yyyy'], 'tanggal_peringatan' => ['Tanggal Peringatan', 20, 'dd/mm/yyyy'],
        'keterangan' => ['Keterangan', 40, ''], 'CreateByName' => ['Dibuat Oleh', 24, ''], 'CreateAt' => ["Dibuat Pada ({$zona})", 24, 'dd/mm/yyyy hh:mm']
    ];
    $KolomRincian = [
        'kode_transaksi' => ['Kode', 22, ''], 'datetime_transaksi' => ["Tanggal ({$zona})", 20, 'dd/mm/yyyy hh:mm'],
        'nama_biaya_operasional' => ['Biaya Operasional', 28, ''], 'rincian' => ['Rincian', 40, ''], 'harga' => ['Harga (Rp)', 18, '#,##0'],
        'qty' => ['QTY', 12, 'General'], 'subtotal' => ['Subtotal (Rp)', 18, '#,##0'], 'diskon' => ['Diskon (Rp)', 18, '#,##0'], 'total' => ['Total (Rp)', 18, '#,##0']
    ];

    // Mengubah waktu menjadi zona waktu pengguna; tempo transaksi lunas dikosongkan seperti pada halaman detail
    $lokal = function ($data) {
        foreach (['datetime_transaksi', 'CreateAt'] as $nama) {
            if (isset($data[$nama])) {
                $data[$nama] = UtcKeLokal($data[$nama], 'Y-m-d H:i:s');
            }
        }
        if (($data['status'] ?? '') === 'Lunas') {
            $data['tanggal_tempo'] = $data['tanggal_peringatan'] = null;
        }
        return $data;
    };

    try {
        // Kedua query membaca data pada saat yang sama agar isi sheet saling cocok
        $Conn->begin_transaction(MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT);
        $transaksi = $Conn->query("SELECT t.* " . QueryExportOperasional($Conn))->fetch_all(MYSQLI_ASSOC);
        $rincian   = $Conn->query("SELECT t.kode_transaksi, t.datetime_transaksi, t.nama_biaya_operasional, r.* " . QueryExportOperasional($Conn, 'JOIN transaksi_rincian_operasional r ON r.id_transaksi = t.id_transaksi') . ", r.id_transaksi_rincian_operasional ASC")->fetch_all(MYSQLI_ASSOC);
        $Conn->commit();
        if (empty($transaksi)) {
            PesanGagal('Tidak ada transaksi operasional yang sesuai dengan filter.');
        }
        $spreadsheet = new Spreadsheet();
        TulisSheet($spreadsheet->getActiveSheet(), 'Transaksi', $KolomTransaksi, array_map($lokal, $transaksi));
        TulisSheet($spreadsheet->createSheet(), 'Rincian', $KolomRincian, array_map($lokal, $rincian));
        $spreadsheet->setActiveSheetIndex(0);
        $isiFile = SusunExcel($spreadsheet);
    } catch (Throwable $e) {
        PesanErrorServer('Export transaksi operasional', $e);
    }

    // Catat log lalu kirim file ke browser
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Transaksi Operasional', 'Export Transaksi Operasional');
    KirimExcel($isiFile, 'Transaksi-Operasional-' . WaktuLokal('Y-m-d') . '.xlsx');
?>
