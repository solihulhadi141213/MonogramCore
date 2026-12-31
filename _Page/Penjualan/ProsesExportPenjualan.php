<?php
    use PhpOffice\PhpSpreadsheet\Spreadsheet;

    // Validasi sesi, izin khusus export, dan token CSRF sebelum mengambil data
    $KodeIzin  = 'Export Penjualan';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    include "../Barang/_FungsiExcel.php";

    // Susunan kolom ketiga sheet; tanggal dan jam ditulis dalam zona waktu pengguna
    $zona           = WaktuLokal('T');
    $KolomTransaksi = [
        'kode_transaksi' => ['Kode', 22, ''], 'kategori_transaksi' => ['Kategori', 18, ''], 'datetime_transaksi' => ["Tanggal ({$zona})", 20, 'dd/mm/yyyy hh:mm'],
        'nama_anggota' => ['Member', 28, ''], 'ppn_persen' => ['PPN (%)', 10, 'General'], 'ppn_rp' => ['PPN (Rp)', 16, '#,##0'], 'jumlah' => ['Jumlah (Rp)', 18, '#,##0'],
        'pembayaran' => ['Pembayaran (Rp)', 18, '#,##0'], 'potong' => ['Potong Piutang (Rp)', 20, '#,##0'], 'selisih' => ['Selisih (Rp)', 18, '#,##0'],
        'cash' => ['Cash (Rp)', 18, '#,##0'], 'kembalian' => ['Kembalian (Rp)', 18, '#,##0'], 'status' => ['Status', 10, ''],
        'tanggal_tempo' => ['Tanggal Tempo', 16, 'dd/mm/yyyy'], 'tanggal_peringatan' => ['Tanggal Peringatan', 20, 'dd/mm/yyyy'],
        'keterangan' => ['Keterangan', 40, ''], 'CreateByName' => ['Dibuat Oleh', 24, ''], 'CreateAt' => ["Dibuat Pada ({$zona})", 24, 'dd/mm/yyyy hh:mm']
    ];
    $KolomRincian = [
        'kode_transaksi' => ['Kode', 22, ''], 'kategori_transaksi' => ['Kategori', 18, ''], 'datetime_transaksi' => ["Tanggal ({$zona})", 20, 'dd/mm/yyyy hh:mm'],
        'nama_anggota' => ['Member', 28, ''], 'kode_barang' => ['Kode Barang', 20, ''], 'nama_barang' => ['Nama Barang', 36, ''], 'no_batch' => ['No Batch', 18, ''],
        'harga' => ['Harga (Rp)', 18, '#,##0'], 'qty' => ['QTY', 12, 'General'], 'satuan' => ['Satuan', 12, ''], 'konversi' => ['Isi Satuan', 12, 'General'],
        'sub_total' => ['Subtotal (Rp)', 18, '#,##0'], 'diskon_persen' => ['Diskon (%)', 12, 'General'], 'diskon_rp' => ['Diskon (Rp)', 18, '#,##0'],
        'total' => ['Jumlah (Rp)', 18, '#,##0'], 'ppn_rp' => ['PPN (Rp)', 16, '#,##0']
    ];
    $KolomRetur = [
        'kode_transaksi' => ['Kode Retur', 22, ''], 'datetime_transaksi' => ["Tanggal ({$zona})", 20, 'dd/mm/yyyy hh:mm'], 'kode_asal' => ['Kode Penjualan', 22, ''],
        'nama_anggota' => ['Member', 28, ''], 'kode_barang' => ['Kode Barang', 20, ''], 'nama_barang' => ['Nama Barang', 36, ''], 'qty' => ['QTY', 12, 'General'],
        'satuan' => ['Satuan', 12, ''], 'kondisi_barang' => ['Kondisi', 14, ''], 'jumlah' => ['Nilai Retur (Rp)', 18, '#,##0'], 'potong_piutang' => ['Potong Piutang (Rp)', 20, '#,##0'],
        'pembayaran' => ['Uang Dikembalikan (Rp)', 24, '#,##0'], 'selisih' => ['Sisa Utang (Rp)', 18, '#,##0'], 'status' => ['Status', 10, '']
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
        $data['nama_anggota'] = trim((string)$data['nama_anggota']) ?: 'Umum';
        return $data;
    };

    try {
        // Seluruh query membaca data pada saat yang sama agar isi sheet saling cocok
        $Conn->begin_transaction(MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT);
        $transaksi = $Conn->query("SELECT t.*, COALESCE(p.ppn_persen, 0) AS ppn_persen, COALESCE(p.ppn_rp, 0) AS ppn_rp,
            COALESCE((SELECT SUM(x.potong_piutang) FROM transaksi_retur x WHERE x.id_transaksi_retur = t.id_transaksi OR x.id_transaksi_referensi_retur = t.id_transaksi), 0) AS potong "
            . QueryExportPenjualan($Conn, 'LEFT JOIN transaksi_ppn p ON p.id_transaksi = t.id_transaksi'))->fetch_all(MYSQLI_ASSOC);
        $rincian = $Conn->query("SELECT t.kode_transaksi, t.kategori_transaksi, t.datetime_transaksi, t.nama_anggota, r.*, b.no_batch "
            . QueryExportPenjualan($Conn, 'JOIN transaksi_rincian r ON r.id_transaksi = t.id_transaksi LEFT JOIN barang_bacth b ON b.id_barang_bacth = r.id_barang_bacth') . ", r.id_transaksi_rincian ASC")->fetch_all(MYSQLI_ASSOC);

        // Retur ikut ditulis walaupun hanya penjualan asalnya yang sesuai dengan filter
        $terpilih = "SELECT t.id_transaksi " . QueryExportPenjualan($Conn);
        $retur    = $Conn->query("SELECT rt.*, a.kode_transaksi AS kode_asal, x.potong_piutang, x.kondisi_barang, r.kode_barang, r.nama_barang, r.qty, r.satuan
            FROM transaksi_retur x
            JOIN transaksi rt ON rt.id_transaksi = x.id_transaksi_retur
            JOIN transaksi a ON a.id_transaksi = x.id_transaksi_referensi_retur
            JOIN transaksi_rincian r ON r.id_transaksi = x.id_transaksi_retur
            WHERE x.id_transaksi_retur IN ({$terpilih}) OR x.id_transaksi_referensi_retur IN ({$terpilih})
            ORDER BY rt.datetime_transaksi DESC, rt.id_transaksi DESC")->fetch_all(MYSQLI_ASSOC);
        $Conn->commit();
        if (empty($transaksi)) {
            PesanGagal('Tidak ada transaksi penjualan yang sesuai dengan filter.');
        }
        $spreadsheet = new Spreadsheet();
        TulisSheet($spreadsheet->getActiveSheet(), 'Transaksi', $KolomTransaksi, array_map($lokal, $transaksi));
        TulisSheet($spreadsheet->createSheet(), 'Rincian', $KolomRincian, array_map($lokal, $rincian));
        TulisSheet($spreadsheet->createSheet(), 'Retur', $KolomRetur, array_map($lokal, $retur));
        $spreadsheet->setActiveSheetIndex(0);
        $isiFile = SusunExcel($spreadsheet);
    } catch (Throwable $e) {
        PesanErrorServer('Export penjualan', $e);
    }

    // Catat log lalu kirim file ke browser
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Penjualan', 'Export Penjualan');
    KirimExcel($isiFile, 'Penjualan-' . WaktuLokal('Y-m-d') . '.xlsx');
?>
