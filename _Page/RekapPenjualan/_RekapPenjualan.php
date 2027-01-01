<?php
    // Berkas pendukung: pengaturan laporan Rekapitulasi Penjualan
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    return [
        'izin'    => 'Rekap Penjualan',
        'judul'   => 'Rekapitulasi Penjualan',
        'ikon'    => 'bi-cart-check',
        'file'    => 'Rekap-Penjualan',
        'catatan' => 'Nilai penjualan dan retur termasuk PPN. Retur dihitung pada tanggal retur, dan kolom PPN sudah dikurangi PPN retur.',

        // Kolom tabel rekap: nama => [judul, jenis]
        'kolom'   => [
            'transaksi' => ['Transaksi', 'angka'],
            'jumlah'    => ['Penjualan', 'rupiah'],
            'retur'     => ['Retur', 'rupiah'],
            'bersih'    => ['Penjualan Bersih', 'rupiah'],
            'ppn'       => ['PPN', 'rupiah']
        ],
        'grafik'  => ['jumlah' => '#285de8', 'retur' => '#f59e0b'],
        'kartu'   => ['transaksi', 'jumlah', 'retur', 'bersih', 'ppn'],
        'hitung'  => fn($Conn, $periode) => HitungJualBeli($Conn, $periode, 'Penjualan'),

        // Isi modal saat baris rekap diklik
        'rincian' => RincianJualBeli('Penjualan', 'Member', "COALESCE(NULLIF(t.nama_anggota, ''), 'Umum')")
    ];
?>
