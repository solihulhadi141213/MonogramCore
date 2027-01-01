<?php
    // Berkas pendukung: pengaturan Laporan Laba/Rugi
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Nilai satu transaksi; biaya operasional tidak memiliki penjualan dan harga pokok
    $penjualan = "COALESCE((SELECT SUM(" . NILAI_JUAL . ") FROM transaksi_rincian r WHERE r.id_transaksi = t.id_transaksi AND t.kategori_transaksi <> 'Biaya Operasional'), 0)";
    $pokok     = "COALESCE((SELECT SUM(" . NILAI_POKOK . ") FROM transaksi_rincian r WHERE r.id_transaksi = t.id_transaksi AND t.kategori_transaksi <> 'Biaya Operasional'), 0)";
    $biaya     = "IF(t.kategori_transaksi = 'Biaya Operasional', CAST(t.jumlah AS SIGNED), 0)";

    return [
        'izin'    => 'Laporan Laba Rugi',
        'judul'   => 'Laporan Laba/Rugi',
        'ikon'    => 'bi-clipboard-data',
        'file'    => 'Laba-Rugi',
        'catatan' => 'Penjualan dan biaya dihitung pada tanggal transaksi walaupun belum dibayar. Penjualan bersih sudah dikurangi diskon dan retur, tidak termasuk PPN.',

        // Kolom tabel rekap: nama => [judul, jenis]
        'kolom'   => [
            'bersih' => ['Penjualan Bersih', 'rupiah'],
            'pokok'  => ['Harga Pokok', 'rupiah'],
            'kotor'  => ['Laba Kotor', 'rupiah'],
            'biaya'  => ['Biaya Operasional', 'rupiah'],
            'laba'   => ['Laba/Rugi', 'rupiah']
        ],
        'grafik'  => ['laba' => '#285de8'],
        'kartu'   => ['bersih', 'pokok', 'kotor', 'biaya', 'laba'],
        'hitung'  => function ($Conn, $periode) {
            $biaya = HitungPerPeriode($Conn, "SELECT COALESCE(SUM(jumlah), 0) AS biaya FROM transaksi WHERE kategori_transaksi = 'Biaya Operasional' AND datetime_transaksi >= ? AND datetime_transaksi < ?", $periode);
            return array_map(fn($jual, $keluar) => [
                'bersih' => $jual['bersih'],
                'pokok'  => $jual['pokok'],
                'kotor'  => $jual['laba'],
                'biaya'  => $keluar['biaya'],
                'laba'   => $jual['laba'] - $keluar['biaya']
            ], HitungLabaJual($Conn, $periode), $biaya);
        },

        // Nilai yang belum masuk laba/rugi ditampilkan sebagai catatan agar tidak terlewat
        'tambahan' => function ($Conn, $periode) {
            $awal  = $periode[0];
            $akhir = end($periode);
            $stmt  = $Conn->prepare("SELECT
                (SELECT COALESCE(SUM(tk.nominal), 0) FROM transaksi t JOIN transaksi_kas tk ON tk.id_transaksi = t.id_transaksi
                    WHERE t.kategori_transaksi = 'Mutasi Kas' AND tk.keterangan = 'Biaya Transfer' AND t.datetime_transaksi >= ? AND t.datetime_transaksi < ?) AS transfer,
                (SELECT COALESCE(SUM(b.jumlah), 0) FROM stok_opename o JOIN stok_opename_barang b ON b.id_stok_opename = o.id_stok_opename WHERE o.tanggal >= ? AND o.tanggal <= ?) AS opname");
            // Tanggal stok opname tersimpan sebagai tanggal lokal tanpa jam
            $bulanan = strlen($awal['waktu']) === 10;
            $stmt->execute([$awal['rentang'][0], $akhir['rentang'][1], $bulanan ? $awal['waktu'] : $awal['waktu'] . '-01', $bulanan ? $akhir['waktu'] : $akhir['waktu'] . '-31']);
            $data = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            return 'Belum termasuk dalam laba/rugi periode ini: biaya transfer mutasi kas ' . TampilJumlahKas($data['transfer']) . ' dan selisih stok opname ' . TampilJumlahKas($data['opname']) . ' (minus berarti stok berkurang).';
        },

        // Isi modal saat baris rekap diklik: setiap transaksi pembentuk laba
        'rincian' => [
            'dari'   => 'transaksi t LEFT JOIN transaksi_retur x ON x.id_transaksi_retur = t.id_transaksi',
            'syarat' => "t.kategori_transaksi IN ('Penjualan', 'Retur Penjualan', 'Biaya Operasional')",
            'waktu'  => 't.datetime_transaksi',
            'id'     => 't.id_transaksi',
            'select' => "t.id_transaksi, t.kategori_transaksi AS kategori, t.datetime_transaksi, t.kode_transaksi,
                IF(t.kategori_transaksi = 'Biaya Operasional', t.nama_biaya_operasional, COALESCE(NULLIF(t.nama_anggota, ''), 'Umum')) AS uraian,
                {$penjualan} AS penjualan, {$pokok} AS pokok, {$biaya} AS biaya, {$penjualan} - {$pokok} - {$biaya} AS laba",
            'kolom'  => [
                'datetime_transaksi' => ['Tanggal', 20, 'waktu'],
                'kode_transaksi'     => ['Kode', 22, 'kode'],
                'kategori'           => ['Kategori', 20, 'label'],
                'uraian'             => ['Member/Biaya', 30, 'teks'],
                'penjualan'          => ['Penjualan', 18, 'rupiah'],
                'pokok'              => ['Harga Pokok', 18, 'rupiah'],
                'biaya'              => ['Biaya', 18, 'rupiah'],
                'laba'               => ['Laba/Rugi', 18, 'rupiah']
            ]
        ]
    ];
?>
