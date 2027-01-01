<?php
    // Berkas pendukung: pengaturan riwayat pembelian dan penjualan sebuah kode batch
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    return [
        'izin'          => 'Riwayat Kode Batch',
        'judul'         => 'Riwayat Transaksi Kode Batch',
        'tabel'         => 'barang_bacth',
        'kolomId'       => 'id_barang_bacth',
        'kolomNama'     => 'nama_lengkap',
        'kunci'         => 'r.id_barang_bacth',
        'catatan'       => 'Total belum termasuk PPN. Sisa batch dapat berbeda dari hasil pembelian dikurangi penjualan karena perubahan manual dan retur barang rusak.',

        // Nomor batch hanya unik untuk satu barang, sehingga judulnya memuat nama barang
        'lengkapi'      => function ($Conn, $batch) {
            $barang = AmbilBaris($Conn, 'barang', 'id_barang', (string)$batch['id_barang']);
            return $batch + ['nama_lengkap' => $batch['no_batch'] . ' ' . $barang['nama_barang'], 'satuan' => $barang['satuan_barang']];
        },

        // Harga dan nilai pembelian hanya tampil jika user boleh melihat harga pokok
        'izinTambahan'  => 'Lihat Harga Pokok',
        'kolomTambahan' => ['pembelian' => ['harga', 'diskon', 'total', 'ppn']],

        // Jumlah barang dihitung dalam satuan utama
        'ringkasan'     => function ($Conn, $id, $lengkap, $batch) {
            $jumlah = TANDA_RIWAYAT . ' * ROUND(r.qty * r.konversi, 2)';
            $data   = AmbilRingkasan($Conn, "SELECT COALESCE(SUM(IF(t.kategori_transaksi LIKE '%Pembelian', {$jumlah}, 0)), 0) AS dibeli,
                    COALESCE(SUM(IF(t.kategori_transaksi LIKE '%Penjualan', {$jumlah}, 0)), 0) AS terjual
                FROM transaksi_rincian r JOIN transaksi t ON t.id_transaksi = r.id_transaksi WHERE r.id_barang_bacth = ?", $id);
            return [
                ['Qty Dibeli', 'qty', $data['dibeli'], $batch['satuan']],
                ['Qty Terjual', 'qty', $data['terjual'], $batch['satuan']],
                ['Sisa Batch', 'qty', (float)$batch['qty_batch'], $batch['satuan']]
            ];
        },

        'tab'           => [
            'pembelian' => TabBarang('Pembelian', "t.kategori_transaksi IN ('Pembelian', 'Retur Pembelian')", ['no_batch'], 'Supplier'),
            'penjualan' => TabBarang('Penjualan', SYARAT_JUAL, ['nomor_faktur', 'no_batch'], 'Member')
        ]
    ];
?>
