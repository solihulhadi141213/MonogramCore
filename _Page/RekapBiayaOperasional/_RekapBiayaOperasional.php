<?php
    // Berkas pendukung: pengaturan laporan Rekapitulasi Biaya Operasional
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    return [
        'izin'    => 'Rekap Biaya Operasional',
        'judul'   => 'Rekapitulasi Biaya Operasional',
        'ikon'    => 'bi-cash-coin',
        'file'    => 'Rekap-Biaya-Operasional',
        'catatan' => 'Transaksi dikelompokkan menurut tanggal transaksi; kolom Dibayar dan Belum Dibayar menunjukkan keadaan saat ini.',

        // Kolom tabel rekap: nama => [judul, jenis]
        'kolom'   => [
            'transaksi' => ['Transaksi', 'angka'],
            'jumlah'    => ['Jumlah Biaya', 'rupiah'],
            'dibayar'   => ['Dibayar', 'rupiah'],
            'sisa'      => ['Belum Dibayar', 'rupiah']
        ],
        'grafik'  => ['jumlah' => '#285de8'],
        'kartu'   => ['transaksi', 'jumlah', 'dibayar', 'sisa'],
        'hitung'  => fn($Conn, $periode) => HitungPerPeriode($Conn, "SELECT COUNT(*) AS transaksi, COALESCE(SUM(jumlah), 0) AS jumlah, COALESCE(SUM(pembayaran), 0) AS dibayar, COALESCE(SUM(selisih), 0) AS sisa
            FROM transaksi WHERE kategori_transaksi = 'Biaya Operasional' AND datetime_transaksi >= ? AND datetime_transaksi < ?", $periode),

        // Isi modal saat baris rekap diklik; kolom: nama => [judul, lebar Excel, jenis]
        'rincian' => [
            'dari'   => 'transaksi t',
            'syarat' => "t.kategori_transaksi = 'Biaya Operasional'",
            'waktu'  => 't.datetime_transaksi',
            'id'     => 't.id_transaksi',
            'select' => 't.id_transaksi, t.kategori_transaksi AS kategori, t.datetime_transaksi, t.kode_transaksi, t.nama_biaya_operasional, t.nama_supplier, t.jumlah, t.pembayaran, t.selisih, t.status',
            'kolom'  => [
                'datetime_transaksi'     => ['Tanggal', 20, 'waktu'],
                'kode_transaksi'         => ['Kode', 22, 'kode'],
                'nama_biaya_operasional' => ['Biaya Operasional', 30, 'teks'],
                'nama_supplier'          => ['Supplier', 28, 'teks'],
                'jumlah'                 => ['Jumlah', 18, 'rupiah'],
                'pembayaran'             => ['Dibayar', 18, 'rupiah'],
                'selisih'                => ['Sisa', 18, 'rupiah'],
                'status'                 => ['Status', 12, 'status']
            ]
        ]
    ];
?>
