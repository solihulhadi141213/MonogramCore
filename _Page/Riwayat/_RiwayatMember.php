<?php
    // Berkas pendukung: pengaturan riwayat transaksi member
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    return [
        'izin'      => 'Riwayat Member',
        'judul'     => 'Riwayat Transaksi Member',
        'tabel'     => 'anggota',
        'kolomId'   => 'id_anggota',
        'kolomNama' => 'nama',
        'kunci'     => 't.id_anggota',
        'catatan'   => 'Retur mengurangi belanja. Jumlah transaksi sudah termasuk PPN, sedangkan total barang belum.',

        // Utang member adalah sisa seluruh penjualan yang belum dibayar saat ini
        'ringkasan' => function ($Conn, $id) {
            $data = AmbilRingkasan($Conn, "SELECT COALESCE(SUM(t.kategori_transaksi = 'Penjualan'), 0) AS transaksi,
                    COALESCE(SUM(t.kategori_transaksi = 'Retur Penjualan'), 0) AS retur,
                    COALESCE(SUM(" . TANDA_RIWAYAT . " * CAST(t.jumlah AS SIGNED)), 0) AS belanja,
                    COALESCE(SUM(" . TANDA_RIWAYAT . " * " . DISKON_RIWAYAT . "), 0) AS diskon,
                    COALESCE(SUM(IF(t.status = 'Piutang', t.selisih, 0)), 0) AS utang,
                    COALESCE(SUM(IF(t.status = 'Utang', t.selisih, 0)), 0) AS kembali
                FROM transaksi t WHERE " . SYARAT_JUAL . " AND t.id_anggota = ?", $id);
            $kartu = [
                KartuJumlahTransaksi($data),
                ['Total Belanja', 'rupiah', $data['belanja'], $data['retur'] > 0 ? 'sudah dikurangi retur' : ''],
                ['Total Diskon', 'rupiah', $data['diskon'], ''],
                ['Sisa Utang Member', 'rupiah', $data['utang'], '']
            ];
            // Toko dapat berutang kepada member jika uang retur belum dikembalikan seluruhnya
            if ($data['kembali'] > 0) {
                $kartu[] = ['Utang Toko ke Member', 'rupiah', $data['kembali'], 'uang retur belum dikembalikan'];
            }
            return $kartu;
        },

        'tab'       => [
            'transaksi' => TabTransaksi(SYARAT_JUAL, ['nomor_faktur', 'nama_supplier']),
            'barang'    => TabBarang('Barang Dibeli', SYARAT_JUAL, ['nomor_faktur'])
        ]
    ];
?>
