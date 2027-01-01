<?php
    // Berkas pendukung: pengaturan riwayat uang masuk dan keluar sebuah kas
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Saldo awal dan biaya transfer tidak memiliki data pembayaran, sehingga memakai tanggal transaksinya seperti Laporan Kas
    $waktu = 'COALESCE(b.datetime_pembayaran, t.datetime_transaksi)';

    return [
        'izin'          => 'Riwayat Kas',
        'judul'         => 'Riwayat Mutasi Kas',
        'tabel'         => 'kas',
        'kolomId'       => 'id_kas',
        'kolomNama'     => 'nama_kas',
        'kunci'         => 'tk.id_kas',
        'catatan'       => 'Uang dihitung pada tanggal pembayaran, sama dengan Laporan Kas.',

        // Saldo hanya tampil jika user boleh melihatnya pada daftar kas
        'izinTambahan'  => 'Lihat Saldo Kas',
        'kolomTambahan' => ['mutasi' => ['saldo']],

        // Total masuk dan keluar ikut disembunyikan karena selisihnya adalah saldo
        'ringkasan'     => function ($Conn, $id, $lengkap) {
            $data  = AmbilRingkasan($Conn, "SELECT COUNT(*) AS catatan,
                    COALESCE(SUM(IF(t.kategori_transaksi = 'Saldo Awal', tk.nominal, 0)), 0) AS awal,
                    COALESCE(SUM(IF(t.kategori_transaksi <> 'Saldo Awal' AND tk.arah_kas = 'Masuk', tk.nominal, 0)), 0) AS masuk,
                    COALESCE(SUM(IF(tk.arah_kas = 'Keluar', tk.nominal, 0)), 0) AS keluar
                FROM transaksi_kas tk JOIN transaksi t ON t.id_transaksi = tk.id_transaksi WHERE tk.id_kas = ?", $id);
            $kartu = [['Jumlah Catatan', 'angka', $data['catatan'], '']];
            return $lengkap ? array_merge($kartu, [
                ['Saldo Awal', 'rupiah', $data['awal'], ''],
                ['Total Masuk', 'rupiah', $data['masuk'], ''],
                ['Total Keluar', 'rupiah', $data['keluar'], ''],
                ['Saldo Saat Ini', 'rupiah', $data['awal'] + $data['masuk'] - $data['keluar'], '']
            ]) : $kartu;
        },

        'tab'           => [
            'mutasi' => [
                'judul'  => 'Mutasi',
                'dari'   => 'transaksi_kas tk JOIN transaksi t ON t.id_transaksi = tk.id_transaksi LEFT JOIN transaksi_pembayaran b ON b.id_transaksi_pembayaran = tk.id_transaksi_pembayaran',
                'syarat' => '1 = 1',
                'waktu'  => $waktu,
                'id'     => 'tk.id_transaksi_kas',
                // Saldo dijumlahkan dari catatan pertama; catatan yang lebih lama selalu ikut terbaca walaupun tabel dimuat bertahap.
                // Pihak pada mutasi kas adalah kas lawannya.
                'select' => "t.id_transaksi, t.kategori_transaksi AS kategori, {$waktu} AS waktu_kas, t.kode_transaksi,
                    COALESCE(t.nama_biaya_operasional, t.nama_supplier, t.nama_anggota, (SELECT MAX(k.nama_kas) FROM transaksi_kas l JOIN kas k ON k.id_kas = l.id_kas WHERE l.id_transaksi = tk.id_transaksi AND l.id_kas <> tk.id_kas)) AS pihak,
                    COALESCE(tk.keterangan, t.keterangan) AS keterangan,
                    IF(tk.arah_kas = 'Masuk', tk.nominal, 0) AS masuk, IF(tk.arah_kas = 'Keluar', tk.nominal, 0) AS keluar,
                    SUM(IF(tk.arah_kas = 'Masuk', tk.nominal, -tk.nominal)) OVER (ORDER BY {$waktu}, tk.id_transaksi_kas ROWS UNBOUNDED PRECEDING) AS saldo",
                'kolom'  => [
                    'waktu_kas'      => ['Tanggal', 20, 'waktu'],
                    'kode_transaksi' => ['Kode', 22, 'kode'],
                    'kategori'       => ['Kategori', 20, 'kategori'],
                    'pihak'          => ['Pihak', 28, 'teks'],
                    'keterangan'     => ['Keterangan', 34, 'teks'],
                    'masuk'          => ['Masuk', 18, 'rupiah'],
                    'keluar'         => ['Keluar', 18, 'rupiah'],
                    'saldo'          => ['Saldo', 20, 'rupiah']
                ]
            ]
        ]
    ];
?>
