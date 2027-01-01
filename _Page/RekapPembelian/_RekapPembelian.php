<?php
    // Berkas pendukung: pengaturan laporan Rekapitulasi Pembelian
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    return [
        'izin'    => 'Rekap Pembelian',
        'judul'   => 'Rekapitulasi Pembelian',
        'ikon'    => 'bi-bag-plus',
        'file'    => 'Rekap-Pembelian',
        'catatan' => 'Nilai pembelian dan retur termasuk PPN. Retur dihitung pada tanggal retur, dan kolom PPN sudah dikurangi PPN retur.',

        // Kolom tabel rekap: nama => [judul, jenis]
        'kolom'   => [
            'transaksi' => ['Transaksi', 'angka'],
            'jumlah'    => ['Pembelian', 'rupiah'],
            'retur'     => ['Retur', 'rupiah'],
            'bersih'    => ['Pembelian Bersih', 'rupiah'],
            'ppn'       => ['PPN', 'rupiah']
        ],
        'grafik'  => ['jumlah' => '#285de8', 'retur' => '#f59e0b'],
        'kartu'   => ['transaksi', 'jumlah', 'retur', 'bersih', 'ppn'],
        'hitung'  => fn($Conn, $periode) => HitungJualBeli($Conn, $periode, 'Pembelian'),

        // Isi modal saat baris rekap diklik
        'rincian' => RincianJualBeli('Pembelian', 'Supplier', "COALESCE(NULLIF(t.nama_supplier, ''), '-')")
    ];
?>
