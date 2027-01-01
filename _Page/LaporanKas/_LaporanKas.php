<?php
    // Berkas pendukung: pengaturan Laporan Kas
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Saldo awal dan biaya transfer tidak memiliki data pembayaran, sehingga memakai tanggal transaksinya
    $waktuKas  = 'COALESCE(b.datetime_pembayaran, t.datetime_transaksi)';
    $sumberKas = 'transaksi_kas tk JOIN transaksi t ON t.id_transaksi = tk.id_transaksi LEFT JOIN transaksi_pembayaran b ON b.id_transaksi_pembayaran = tk.id_transaksi_pembayaran';

    return [
        'izin'     => 'Laporan Kas',
        'judul'    => 'Laporan Kas',
        'ikon'     => 'bi-wallet2',
        'file'     => 'Laporan-Kas',
        'catatan'  => 'Uang dihitung pada tanggal pembayaran. Pada Semua Kas, mutasi antarkas tidak dihitung karena uangnya hanya berpindah, sedangkan biaya transfernya tetap dihitung keluar.',
        'pilihKas' => true,

        // Kolom tabel rekap: nama => [judul, jenis]
        'kolom'    => [
            'awal'   => ['Saldo Awal', 'rupiah'],
            'masuk'  => ['Masuk', 'rupiah'],
            'keluar' => ['Keluar', 'rupiah'],
            'akhir'  => ['Saldo Akhir', 'rupiah']
        ],
        'grafik'   => ['masuk' => '#16a34a', 'keluar' => '#dc3545'],
        'kartu'    => ['awal', 'masuk', 'keluar', 'akhir'],

        // Total saldo bukan penjumlahan, melainkan saldo pada awal dan akhir seluruh periode
        'total'    => fn($baris, $total) => array_merge($total, ['awal' => $baris[0]['awal'], 'akhir' => end($baris)['akhir']]),

        // Membatasi laporan pada satu kas; tanpa pilihan, semua kas dihitung tanpa mutasi antarkas
        'saring'   => function ($Conn, $laporan) use ($waktuKas, $sumberKas) {
            $pilihan = $_POST['id_kas'] ?? '';
            $syarat  = "(t.kategori_transaksi <> 'Mutasi Kas' OR tk.keterangan = 'Biaya Transfer')";
            if ($pilihan !== '') {
                $kas = is_string($pilihan) && ctype_digit($pilihan) ? AmbilBaris($Conn, 'kas', 'id_kas', $pilihan) : null;
                if (empty($kas)) {
                    PesanGagal('Kas tidak ditemukan. Muat ulang halaman dan coba kembali.');
                }
                $syarat = 'tk.id_kas = ' . (int)$kas['id_kas'];
                $laporan['file'] .= '-' . trim(preg_replace('/[^A-Za-z0-9]+/', '-', $kas['nama_kas']), '-');
            }
            $laporan['keterangan']        = ' - ' . ($kas['nama_kas'] ?? 'Semua Kas');
            $laporan['rincian']['syarat'] = $syarat;
            $laporan['hitung']            = function ($Conn, $periode) use ($syarat, $waktuKas, $sumberKas) {
                // INTERVAL memberi nomor periode untuk setiap catatan: 0 = sebelum periode pertama, sehingga tabel cukup dibaca satu kali
                $angka = fn($waktu) => preg_replace('/\D/', '', $waktu);
                $batas = implode(', ', array_merge(array_map(fn($bagian) => $angka($bagian['rentang'][0]), $periode), [$angka(end($periode)['rentang'][1])]));
                $hasil = $Conn->query("SELECT INTERVAL({$waktuKas} + 0, {$batas}) AS nomor, SUM(IF(tk.arah_kas = 'Masuk', tk.nominal, 0)) AS masuk, SUM(IF(tk.arah_kas = 'Keluar', tk.nominal, 0)) AS keluar
                    FROM {$sumberKas} WHERE {$syarat} GROUP BY nomor");
                $jumlah = array_column($hasil->fetch_all(MYSQLI_ASSOC), null, 'nomor');

                // Saldo akhir sebuah periode menjadi saldo awal periode berikutnya
                $saldo = (float)($jumlah[0]['masuk'] ?? 0) - (float)($jumlah[0]['keluar'] ?? 0);
                $baris = [];
                foreach ($periode as $i => $bagian) {
                    $masuk   = (float)($jumlah[$i + 1]['masuk'] ?? 0);
                    $keluar  = (float)($jumlah[$i + 1]['keluar'] ?? 0);
                    $baris[] = ['awal' => $saldo, 'masuk' => $masuk, 'keluar' => $keluar, 'akhir' => $saldo += $masuk - $keluar];
                }
                return $baris;
            };
            return $laporan;
        },

        // Isi modal saat baris rekap diklik; syaratnya diisi oleh saring
        'rincian'  => [
            'dari'   => "{$sumberKas} JOIN kas k ON k.id_kas = tk.id_kas",
            'waktu'  => $waktuKas,
            'id'     => 'tk.id_transaksi_kas',
            'select' => "t.id_transaksi, t.kategori_transaksi AS kategori, {$waktuKas} AS waktu_kas, t.kode_transaksi, k.nama_kas, COALESCE(tk.keterangan, t.keterangan) AS keterangan,
                IF(tk.arah_kas = 'Masuk', tk.nominal, 0) AS masuk, IF(tk.arah_kas = 'Keluar', tk.nominal, 0) AS keluar",
            'kolom'  => [
                'waktu_kas'      => ['Tanggal', 20, 'waktu'],
                'kode_transaksi' => ['Kode', 22, 'kode'],
                'kategori'       => ['Kategori', 20, 'label'],
                'nama_kas'       => ['Kas', 22, 'teks'],
                'keterangan'     => ['Keterangan', 34, 'teks'],
                'masuk'          => ['Masuk', 18, 'rupiah'],
                'keluar'         => ['Keluar', 18, 'rupiah']
            ]
        ]
    ];
?>
