<?php
    // Berkas pendukung: pengaturan riwayat pembelian, penjualan, dan stok opname sebuah barang
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    return [
        'izin'          => 'Riwayat Barang',
        'judul'         => 'Riwayat Transaksi Barang',
        'tabel'         => 'barang',
        'kolomId'       => 'id_barang',
        'kolomNama'     => 'nama_barang',
        'kunci'         => 'r.id_barang',
        'catatan'       => 'Nilai sudah dikurangi diskon dan retur, belum termasuk PPN. Stok dapat berbeda dari hasil pembelian dikurangi penjualan karena stok awal, import, stok opname, perubahan manual, dan retur barang rusak.',

        // Harga dan nilai pembelian hanya tampil jika user boleh melihat harga pokok
        'izinTambahan'  => 'Lihat Harga Pokok',
        'kolomTambahan' => ['pembelian' => ['harga', 'diskon', 'total', 'ppn'], 'opname' => ['harga_beli', 'nilai']],

        // Jumlah barang dihitung dalam satuan utama
        'ringkasan'     => function ($Conn, $id, $lengkap, $barang) {
            $jumlah = TANDA_RIWAYAT . ' * ROUND(r.qty * r.konversi, 2)';
            $nilai  = TANDA_RIWAYAT . ' * r.total';
            $data   = AmbilRingkasan($Conn, "SELECT COALESCE(SUM(IF(t.kategori_transaksi LIKE '%Pembelian', {$jumlah}, 0)), 0) AS dibeli,
                    COALESCE(SUM(IF(t.kategori_transaksi LIKE '%Pembelian', {$nilai}, 0)), 0) AS nilai_beli,
                    COALESCE(SUM(IF(t.kategori_transaksi LIKE '%Penjualan', {$jumlah}, 0)), 0) AS terjual,
                    COALESCE(SUM(IF(t.kategori_transaksi LIKE '%Penjualan', {$nilai}, 0)), 0) AS nilai_jual,
                    MIN(IF(t.kategori_transaksi = 'Pembelian', r.harga_beli, NULL)) AS terendah,
                    MAX(IF(t.kategori_transaksi = 'Pembelian', r.harga_beli, NULL)) AS tertinggi
                FROM transaksi_rincian r JOIN transaksi t ON t.id_transaksi = r.id_transaksi WHERE r.id_barang = ?", $id);
            $satuan = $barang['satuan_barang'];
            $beli   = ['Qty Dibeli', 'qty', $data['dibeli'], $satuan];
            $jual   = [['Qty Terjual', 'qty', $data['terjual'], $satuan], ['Nilai Penjualan', 'rupiah', $data['nilai_jual'], '']];
            $stok   = ['Stok Saat Ini', 'qty', (float)$barang['stok_barang'], $satuan];
            if (!$lengkap) {
                return [$beli, ...$jual, $stok];
            }

            // Harga beli per satuan utama setelah diskon, tanpa PPN
            $terakhir = AmbilRingkasan($Conn, "SELECT (SELECT r.harga_beli FROM transaksi_rincian r JOIN transaksi t ON t.id_transaksi = r.id_transaksi
                    WHERE r.id_barang = b.id_barang AND t.kategori_transaksi = 'Pembelian' ORDER BY t.datetime_transaksi DESC, r.id_transaksi_rincian DESC LIMIT 1) AS harga
                FROM barang b WHERE b.id_barang = ?", $id);
            $per = 'per ' . $satuan;
            return [
                $beli, ['Nilai Pembelian', 'rupiah', $data['nilai_beli'], ''], ...$jual, $stok,
                ['Harga Beli Terakhir', 'rupiah', $terakhir['harga'], $per],
                ['Harga Beli Terendah', 'rupiah', $data['terendah'], $per],
                ['Harga Beli Tertinggi', 'rupiah', $data['tertinggi'], $per]
            ];
        },

        'tab'           => [
            'pembelian' => TabBarang('Pembelian', "t.kategori_transaksi IN ('Pembelian', 'Retur Pembelian')", [], 'Supplier'),
            'penjualan' => TabBarang('Penjualan', SYARAT_JUAL, ['nomor_faktur'], 'Member'),
            'opname'    => [
                'judul'  => 'Stok Opname',
                'dari'   => 'stok_opename_barang r JOIN stok_opename s ON s.id_stok_opename = r.id_stok_opename',
                'syarat' => '1 = 1',
                'waktu'  => 'CAST(s.tanggal AS DATETIME)',
                'id'     => 'r.id_stok_opename_barang',
                'select' => "s.tanggal, IF(s.status = 1, 'Selesai', 'Dalam Pengerjaan') AS sesi, r.stok_awal, r.stok_akhir, r.stok_gap, r.harga_beli, r.jumlah AS nilai, r.keterangan",
                'kolom'  => [
                    'tanggal'    => ['Tanggal', 16, 'tanggal'],
                    'sesi'       => ['Sesi', 20, 'label'],
                    'stok_awal'  => ['Stok Sistem', 16, 'qty'],
                    'stok_akhir' => ['Stok Fisik', 16, 'qty'],
                    'stok_gap'   => ['Selisih', 14, 'qty'],
                    'harga_beli' => ['Harga Beli', 16, 'rupiah'],
                    'nilai'      => ['Nilai Selisih', 18, 'rupiah'],
                    'keterangan' => ['Keterangan', 36, 'teks']
                ]
            ]
        ]
    ];
?>
