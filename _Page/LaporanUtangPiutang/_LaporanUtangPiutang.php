<?php
    // Berkas pendukung: pengaturan Laporan Utang/Piutang
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Nilai yang belum dibayar saat transaksi dibuat. Retur penjualan hanya menjadi utang atas bagian yang tidak dipotong dari piutang.
    $sumber = 'transaksi t LEFT JOIN transaksi_retur x ON x.id_transaksi_retur = t.id_transaksi';
    $syarat = "t.kategori_transaksi IN ('Pembelian', 'Penjualan', 'Retur Penjualan')";
    $awal   = "GREATEST(0, CAST(t.jumlah AS SIGNED) - COALESCE(CAST(x.potong_piutang AS SIGNED), 0)
        - COALESCE((SELECT SUM(b.nominal) FROM transaksi_pembayaran b WHERE b.id_transaksi = t.id_transaksi AND b.datetime_pembayaran <= t.datetime_transaksi), 0))";
    $sisa   = 'COALESCE(CAST(t.selisih AS SIGNED), 0)';

    return [
        'izin'    => 'Daftar Utang Piutang',
        'judul'   => 'Laporan Utang/Piutang',
        'ikon'    => 'bi-journal-text',
        'file'    => 'Utang-Piutang',
        'catatan' => 'Utang berasal dari pembelian dan pengembalian uang retur penjualan, sedangkan piutang berasal dari penjualan. Kolom Baru adalah nilai yang belum dibayar saat transaksi dibuat; kolom Sisa adalah sisanya saat ini dari transaksi pada periode tersebut. Utang biaya operasional ada pada Rekapitulasi Biaya Operasional.',

        // Kolom tabel rekap: nama => [judul, jenis]
        'kolom'   => [
            'utang'        => ['Utang Baru', 'rupiah'],
            'sisa_utang'   => ['Sisa Utang', 'rupiah'],
            'piutang'      => ['Piutang Baru', 'rupiah'],
            'sisa_piutang' => ['Sisa Piutang', 'rupiah']
        ],
        'grafik'  => ['sisa_utang' => '#dc3545', 'sisa_piutang' => '#285de8'],
        'kartu'   => ['utang', 'sisa_utang', 'piutang', 'sisa_piutang'],
        'hitung'  => fn($Conn, $periode) => HitungPerPeriode($Conn, "SELECT COALESCE(SUM(IF(piutang, 0, awal)), 0) AS utang, COALESCE(SUM(IF(piutang, 0, sisa)), 0) AS sisa_utang,
                COALESCE(SUM(IF(piutang, awal, 0)), 0) AS piutang, COALESCE(SUM(IF(piutang, sisa, 0)), 0) AS sisa_piutang
            FROM (SELECT t.kategori_transaksi = 'Penjualan' AS piutang, {$awal} AS awal, {$sisa} AS sisa
                FROM {$sumber} WHERE {$syarat} AND t.datetime_transaksi >= ? AND t.datetime_transaksi < ?) h", $periode),

        // Isi modal saat baris rekap diklik: transaksi yang pernah atau masih memiliki utang atau piutang
        'rincian' => [
            'dari'   => "{$sumber} LEFT JOIN transaksi_tempo tp ON tp.id_transaksi = t.id_transaksi",
            'syarat' => "{$syarat} AND ({$sisa} > 0 OR {$awal} > 0)",
            'waktu'  => 't.datetime_transaksi',
            'id'     => 't.id_transaksi',
            'select' => "t.id_transaksi, t.kategori_transaksi AS kategori, t.datetime_transaksi, t.kode_transaksi, IF(t.kategori_transaksi = 'Penjualan', 'Piutang', 'Utang') AS jenis,
                COALESCE(NULLIF(t.nama_supplier, ''), NULLIF(t.nama_anggota, ''), IF(t.kategori_transaksi = 'Pembelian', '-', 'Umum')) AS pihak,
                {$awal} AS awal, {$awal} - {$sisa} AS terbayar, {$sisa} AS sisa, tp.tanggal_tempo, t.status",
            'kolom'  => [
                'datetime_transaksi' => ['Tanggal', 20, 'waktu'],
                'kode_transaksi'     => ['Kode', 22, 'kode'],
                'jenis'              => ['Jenis', 12, 'label'],
                'pihak'              => ['Supplier/Member', 30, 'teks'],
                'awal'               => ['Nilai Awal', 18, 'rupiah'],
                'terbayar'           => ['Dibayar/Retur', 18, 'rupiah'],
                'sisa'               => ['Sisa', 18, 'rupiah'],
                'tanggal_tempo'      => ['Jatuh Tempo', 16, 'tempo']
            ]
        ]
    ];
?>
