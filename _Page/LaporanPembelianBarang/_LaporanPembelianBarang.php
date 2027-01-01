<?php
    // Berkas pendukung: pengaturan Laporan Pembelian Barang
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Setiap barang yang dibeli atau diretur; nilai retur ditulis minus dan tidak termasuk PPN
    $sumber = 'transaksi t JOIN transaksi_rincian r ON r.id_transaksi = t.id_transaksi';
    $syarat = "t.kategori_transaksi IN ('Pembelian', 'Retur Pembelian')";
    $tanda  = "IF(t.kategori_transaksi = 'Pembelian', 1, -1)";

    return [
        'izin'    => 'Laporan Pembelian Barang',
        'judul'   => 'Laporan Pembelian Barang',
        'ikon'    => 'bi-basket',
        'file'    => 'Pembelian-Barang',
        'catatan' => 'Nilai pembelian adalah harga beli dikali QTY setelah diskon, tidak termasuk PPN. Jumlah Barang dihitung dalam satuan utama setelah dikurangi retur. Retur dihitung pada tanggal retur.',

        // Kolom tabel rekap: nama => [judul, jenis]
        'kolom'   => [
            'jumlah'    => ['Jumlah Barang', 'qty'],
            'pembelian' => ['Nilai Pembelian', 'rupiah'],
            'retur'     => ['Retur', 'rupiah'],
            'bersih'    => ['Pembelian Bersih', 'rupiah']
        ],
        'grafik'  => ['bersih' => '#285de8'],
        'kartu'   => ['jumlah', 'pembelian', 'retur', 'bersih'],
        'hitung'  => fn($Conn, $periode) => HitungPerPeriode($Conn, "SELECT jumlah, pembelian, retur, pembelian - retur AS bersih FROM (
            SELECT COALESCE(SUM({$tanda} * ROUND(r.qty * r.konversi, 2)), 0) AS jumlah,
                COALESCE(SUM(IF(t.kategori_transaksi = 'Pembelian', r.total, 0)), 0) AS pembelian,
                COALESCE(SUM(IF(t.kategori_transaksi = 'Pembelian', 0, r.total)), 0) AS retur
            FROM {$sumber} WHERE {$syarat} AND t.datetime_transaksi >= ? AND t.datetime_transaksi < ?) h", $periode),

        // Isi modal saat baris rekap diklik: setiap barang yang dibeli atau diretur
        'rincian' => [
            'dari'   => $sumber,
            'syarat' => $syarat,
            'waktu'  => 't.datetime_transaksi',
            'id'     => 'r.id_transaksi_rincian',
            'select' => "t.id_transaksi, t.kategori_transaksi AS kategori, t.datetime_transaksi, t.kode_transaksi, IF(t.kategori_transaksi = 'Pembelian', 'Pembelian', 'Retur') AS jenis,
                r.nama_barang, CONCAT(REPLACE(CAST(r.qty AS DOUBLE), '.', ','), ' ', COALESCE(r.satuan, ''), IF(r.konversi = 1, '', CONCAT(' (isi ', REPLACE(CAST(r.konversi AS DOUBLE), '.', ','), ')'))) AS qty, {$tanda} * ROUND(r.qty * r.konversi, 2) AS jumlah,
                r.harga, {$tanda} * COALESCE(r.diskon_rp, 0) AS diskon, {$tanda} * r.total AS nilai",
            'kolom'  => [
                'datetime_transaksi' => ['Tanggal', 20, 'waktu'],
                'kode_transaksi'     => ['Kode', 22, 'kode'],
                'jenis'              => ['Jenis', 14, 'label'],
                'nama_barang'        => ['Barang', 34, 'teks'],
                'qty'                => ['QTY', 14, 'label'],
                'harga'              => ['Harga Beli', 18, 'rupiah'],
                'diskon'             => ['Diskon', 18, 'rupiah'],
                'nilai'              => ['Nilai', 18, 'rupiah'],
                // Hanya ditulis pada file export agar jumlahnya dapat dihitung di Excel
                'jumlah'             => ['Jumlah (Satuan Utama)', 22, 'qty', true]
            ]
        ]
    ];
?>
