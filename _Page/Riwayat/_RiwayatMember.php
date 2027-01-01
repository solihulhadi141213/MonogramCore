<?php
    // Berkas pendukung: pengaturan riwayat transaksi member
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Retur ditulis minus karena mengurangi penjualan
    $tanda = "IF(t.kategori_transaksi = 'Penjualan', 1, -1)";

    return [
        'izin'      => 'Riwayat Member',
        'judul'     => 'Riwayat Transaksi Member',
        'tabel'     => 'anggota',
        'kolomId'   => 'id_anggota',
        'kolomNama' => 'nama',
        'kunci'     => 't.id_anggota',
        'catatan'   => 'Retur mengurangi belanja. Jumlah transaksi sudah termasuk PPN, sedangkan total barang belum.',

        // Utang member adalah sisa seluruh penjualan yang belum dibayar saat ini
        'ringkasan' => function ($Conn, $id) use ($tanda) {
            $stmt = $Conn->prepare("SELECT COALESCE(SUM(t.kategori_transaksi = 'Penjualan'), 0) AS transaksi,
                    COALESCE(SUM(t.kategori_transaksi = 'Retur Penjualan'), 0) AS retur,
                    COALESCE(SUM({$tanda} * CAST(t.jumlah AS SIGNED)), 0) AS belanja,
                    COALESCE(SUM({$tanda} * COALESCE((SELECT SUM(r.diskon_rp) FROM transaksi_rincian r WHERE r.id_transaksi = t.id_transaksi), 0)), 0) AS diskon,
                    COALESCE(SUM(IF(t.status = 'Piutang', t.selisih, 0)), 0) AS utang,
                    COALESCE(SUM(IF(t.status = 'Utang', t.selisih, 0)), 0) AS kembali
                FROM transaksi t WHERE " . SYARAT_JUAL . " AND t.id_anggota = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $kartu = [
                ['Jumlah Transaksi', 'angka', (int)$data['transaksi'], $data['retur'] > 0 ? 'dan ' . TampilNilai('angka', $data['retur']) . ' retur' : ''],
                ['Total Belanja', 'rupiah', (float)$data['belanja'], $data['retur'] > 0 ? 'sudah dikurangi retur' : ''],
                ['Total Diskon', 'rupiah', (float)$data['diskon'], ''],
                ['Sisa Utang Member', 'rupiah', (float)$data['utang'], '']
            ];
            // Toko dapat berutang kepada member jika uang retur belum dikembalikan seluruhnya
            if ($data['kembali'] > 0) {
                $kartu[] = ['Utang Toko ke Member', 'rupiah', (float)$data['kembali'], 'uang retur belum dikembalikan'];
            }
            return $kartu;
        },

        'tab'       => [
            'transaksi' => [
                'judul'  => 'Transaksi',
                'dari'   => 'transaksi t',
                'syarat' => SYARAT_JUAL,
                'waktu'  => 't.datetime_transaksi',
                'id'     => 't.id_transaksi',
                'select' => "t.id_transaksi, t.kategori_transaksi AS kategori, t.datetime_transaksi, t.kode_transaksi,
                    {$tanda} * COALESCE((SELECT SUM(r.diskon_rp) FROM transaksi_rincian r WHERE r.id_transaksi = t.id_transaksi), 0) AS diskon,
                    {$tanda} * " . PPN_TRANSAKSI . " AS ppn, {$tanda} * CAST(t.jumlah AS SIGNED) AS jumlah,
                    {$tanda} * CAST(t.pembayaran AS SIGNED) AS dibayar, {$tanda} * CAST(t.selisih AS SIGNED) AS sisa, t.status",
                'kolom'  => [
                    'datetime_transaksi' => ['Tanggal', 20, 'waktu'],
                    'kode_transaksi'     => ['Kode', 22, 'kode'],
                    'kategori'           => ['Kategori', 18, 'kategori'],
                    'diskon'             => ['Diskon', 16, 'rupiah'],
                    'ppn'                => ['PPN', 16, 'rupiah'],
                    'jumlah'             => ['Jumlah', 18, 'rupiah'],
                    'dibayar'            => ['Dibayar', 18, 'rupiah'],
                    'sisa'               => ['Sisa', 18, 'rupiah'],
                    'status'             => ['Status', 12, 'status']
                ]
            ],
            'barang'    => [
                'judul'  => 'Barang Dibeli',
                'dari'   => 'transaksi t JOIN transaksi_rincian r ON r.id_transaksi = t.id_transaksi',
                'syarat' => SYARAT_JUAL,
                'waktu'  => 't.datetime_transaksi',
                'id'     => 'r.id_transaksi_rincian',
                'select' => "t.id_transaksi, t.kategori_transaksi AS kategori, t.datetime_transaksi, t.kode_transaksi, r.kode_barang, r.nama_barang, r.harga,
                    {$tanda} * r.qty AS qty, r.satuan, {$tanda} * r.diskon_rp AS diskon, {$tanda} * r.total AS total, {$tanda} * r.ppn_rp AS ppn",
                'kolom'  => [
                    'datetime_transaksi' => ['Tanggal', 20, 'waktu'],
                    'kode_transaksi'     => ['Kode', 22, 'kode'],
                    'kategori'           => ['Kategori', 18, 'kategori'],
                    'kode_barang'        => ['Kode Barang', 18, 'teks', true],
                    'nama_barang'        => ['Barang', 34, 'teks'],
                    'harga'              => ['Harga', 16, 'rupiah'],
                    'qty'                => ['Qty', 10, 'qty'],
                    'satuan'             => ['Satuan', 12, 'label'],
                    'diskon'             => ['Diskon', 16, 'rupiah'],
                    'total'              => ['Total', 18, 'rupiah'],
                    'ppn'                => ['PPN', 16, 'rupiah', true]
                ]
            ]
        ]
    ];
?>
