<?php
    // Berkas pendukung: pengaturan Laporan Estimasi Laba
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Margin adalah laba dibagi penjualan bersih; kosong jika tidak ada penjualan bersih
    $margin = fn($baris) => ['margin' => $baris['bersih'] > 0 ? $baris['laba'] / $baris['bersih'] * 100 : null] + $baris;

    return [
        'izin'    => 'Laporan Estimasi Laba',
        'judul'   => 'Laporan Estimasi Laba',
        'ikon'    => 'bi-graph-up-arrow',
        'file'    => 'Estimasi-Laba',
        'catatan' => 'Penjualan bersih sudah dikurangi diskon dan retur, tidak termasuk PPN. Harga pokok memakai harga saat transaksi. Barang retur yang rusak tidak mengurangi harga pokok, sehingga menjadi kerugian.',

        // Kolom tabel rekap: nama => [judul, jenis]
        'kolom'   => [
            'bersih' => ['Penjualan Bersih', 'rupiah'],
            'pokok'  => ['Harga Pokok', 'rupiah'],
            'laba'   => ['Estimasi Laba', 'rupiah'],
            'margin' => ['Margin', 'persen']
        ],
        'grafik'  => ['laba' => '#16a34a'],
        'kartu'   => ['bersih', 'pokok', 'laba', 'margin'],
        'hitung'  => fn($Conn, $periode) => array_map($margin, HitungLabaJual($Conn, $periode)),
        'total'   => fn($baris, $total) => $margin($total),

        // Isi modal saat baris rekap diklik: setiap barang yang dijual atau diretur
        'rincian' => [
            'dari'   => SUMBER_JUAL,
            'syarat' => SYARAT_JUAL,
            'waktu'  => 't.datetime_transaksi',
            'id'     => 'r.id_transaksi_rincian',
            'select' => "t.id_transaksi, t.kategori_transaksi AS kategori, t.datetime_transaksi, t.kode_transaksi, IF(x.kondisi_barang = 'Rusak', 'Retur Rusak', IF(t.kategori_transaksi = 'Penjualan', 'Penjualan', 'Retur')) AS jenis,
                r.nama_barang, CONCAT(REPLACE(CAST(r.qty AS DOUBLE), '.', ','), ' ', COALESCE(r.satuan, '')) AS qty, " . NILAI_JUAL . " AS penjualan, " . NILAI_POKOK . " AS pokok, " . NILAI_JUAL . " - " . NILAI_POKOK . " AS laba",
            'kolom'  => [
                'datetime_transaksi' => ['Tanggal', 20, 'waktu'],
                'kode_transaksi'     => ['Kode', 22, 'kode'],
                'jenis'              => ['Jenis', 14, 'label'],
                'nama_barang'        => ['Barang', 34, 'teks'],
                'qty'                => ['QTY', 14, 'label'],
                'penjualan'          => ['Penjualan', 18, 'rupiah'],
                'pokok'              => ['Harga Pokok', 18, 'rupiah'],
                'laba'               => ['Laba', 18, 'rupiah']
            ]
        ]
    ];
?>
