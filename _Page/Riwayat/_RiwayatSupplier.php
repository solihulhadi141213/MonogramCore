<?php
    // Berkas pendukung: pengaturan riwayat transaksi supplier
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    return [
        'izin'      => 'Riwayat Supplier',
        'judul'     => 'Riwayat Transaksi Supplier',
        'tabel'     => 'supplier',
        'kolomId'   => 'id_supplier',
        'kolomNama' => 'nama_supplier',
        'kunci'     => 't.id_supplier',
        'catatan'   => 'Retur mengurangi pembelian. Jumlah transaksi sudah termasuk PPN, sedangkan total barang belum.',

        // Supplier dapat dipakai pada pembelian maupun biaya operasional, sehingga utang toko dihitung dari keduanya
        'ringkasan' => function ($Conn, $id) {
            $data = AmbilRingkasan($Conn, "SELECT COALESCE(SUM(t.kategori_transaksi <> 'Retur Pembelian'), 0) AS transaksi,
                    COALESCE(SUM(t.kategori_transaksi = 'Retur Pembelian'), 0) AS retur,
                    COALESCE(SUM(IF(t.kategori_transaksi = 'Biaya Operasional', 0, " . TANDA_RIWAYAT . " * CAST(t.jumlah AS SIGNED))), 0) AS pembelian,
                    COALESCE(SUM(IF(t.kategori_transaksi = 'Biaya Operasional', t.jumlah, 0)), 0) AS operasional,
                    COALESCE(SUM(" . TANDA_RIWAYAT . " * " . DISKON_RIWAYAT . "), 0) AS diskon,
                    COALESCE(SUM(IF(t.status = 'Utang', t.selisih, 0)), 0) AS utang
                FROM transaksi t WHERE t.id_supplier = ?", $id);
            $kartu = [
                KartuJumlahTransaksi($data),
                ['Total Pembelian', 'rupiah', $data['pembelian'], $data['retur'] > 0 ? 'sudah dikurangi retur' : '']
            ];
            if ($data['operasional'] > 0) {
                $kartu[] = ['Biaya Operasional', 'rupiah', $data['operasional'], ''];
            }
            $kartu[] = ['Total Diskon', 'rupiah', $data['diskon'], ''];
            $kartu[] = ['Sisa Utang Toko', 'rupiah', $data['utang'], ''];
            return $kartu;
        },

        'tab'       => [
            'transaksi' => TabTransaksi('1 = 1', ['nama_supplier']),
            'barang'    => TabBarang('Barang Dibeli', "t.kategori_transaksi IN ('Pembelian', 'Retur Pembelian')")
        ]
    ];
?>
