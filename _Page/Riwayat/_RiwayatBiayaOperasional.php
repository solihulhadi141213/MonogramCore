<?php
    // Berkas pendukung: pengaturan riwayat transaksi satu jenis biaya operasional
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    return [
        'izin'      => 'Riwayat Biaya Operasional',
        'judul'     => 'Riwayat Transaksi Biaya',
        'tabel'     => 'biaya_operasional',
        'kolomId'   => 'id_biaya_operasional',
        'kolomNama' => 'nama_biaya_operasional',
        'kunci'     => 't.id_biaya_operasional',
        'catatan'   => 'Jumlah transaksi sudah dikurangi diskon.',
        'ringkasan' => function ($Conn, $id) {
            $data = AmbilRingkasan($Conn, "SELECT COUNT(*) AS transaksi, 0 AS retur, COALESCE(SUM(t.jumlah), 0) AS jumlah,
                    COALESCE(SUM(t.pembayaran), 0) AS dibayar, COALESCE(SUM(t.selisih), 0) AS sisa
                FROM transaksi t WHERE t.id_biaya_operasional = ?", $id);
            return [
                KartuJumlahTransaksi($data),
                ['Total Biaya', 'rupiah', $data['jumlah'], ''],
                ['Sudah Dibayar', 'rupiah', $data['dibayar'], ''],
                ['Sisa Utang', 'rupiah', $data['sisa'], '']
            ];
        },

        'tab'       => [
            'transaksi' => TabTransaksi('1 = 1', ['kategori', 'nomor_faktur', 'ppn']),
            'rincian'   => [
                'judul'  => 'Rincian',
                'dari'   => 'transaksi t JOIN transaksi_rincian_operasional r ON r.id_transaksi = t.id_transaksi',
                'syarat' => '1 = 1',
                'waktu'  => 't.datetime_transaksi',
                'id'     => 'r.id_transaksi_rincian_operasional',
                'select' => 't.id_transaksi, t.kategori_transaksi AS kategori, t.datetime_transaksi, t.kode_transaksi, t.nama_supplier, r.rincian, r.harga, r.qty, r.diskon, r.total',
                'kolom'  => [
                    'datetime_transaksi' => ['Tanggal', 20, 'waktu'],
                    'kode_transaksi'     => ['Kode', 22, 'kode'],
                    'nama_supplier'      => ['Supplier', 28, 'teks', true],
                    'rincian'            => ['Rincian', 36, 'teks'],
                    'harga'              => ['Harga', 16, 'rupiah'],
                    'qty'                => ['Qty', 10, 'qty'],
                    'diskon'             => ['Diskon', 16, 'rupiah'],
                    'total'              => ['Total', 18, 'rupiah']
                ]
            ]
        ]
    ];
?>
