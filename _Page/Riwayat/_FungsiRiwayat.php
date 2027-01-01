<?php
    // Berkas pendukung: riwayat transaksi sebuah data master. Tabel dan export memakai fungsi laporan.
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include_once __DIR__ . "/../Laporan/_FungsiLaporan.php";

    // Halaman yang memiliki riwayat; setiap jenis memiliki berkas pengaturan _Riwayat<jenis>.php
    const DAFTAR_RIWAYAT = ['Anggota' => 'Member', 'Supplier' => 'Supplier', 'Kas' => 'Kas', 'BiayaOperasional' => 'BiayaOperasional', 'Barang' => 'Barang', 'BarangExpired' => 'KodeBatch'];

    // Riwayat selalu memuat semua waktu
    const SEMUA_WAKTU = ['1000-01-01 00:00:00', '9999-12-31 23:59:59'];

    // Retur ditulis minus karena mengurangi nilai transaksi
    const TANDA_RIWAYAT = "IF(t.kategori_transaksi LIKE 'Retur%', -1, 1)";

    // Diskon satu transaksi, baik rincian barang maupun rincian biaya operasional
    const DISKON_RIWAYAT = '(COALESCE((SELECT SUM(r.diskon_rp) FROM transaksi_rincian r WHERE r.id_transaksi = t.id_transaksi), 0)
        + COALESCE((SELECT SUM(o.diskon) FROM transaksi_rincian_operasional o WHERE o.id_transaksi = t.id_transaksi), 0))';

    // Tab Transaksi; $tanpa berisi kolom yang tidak diperlukan oleh riwayat tersebut
    function TabTransaksi($syarat, $tanpa = []) {
        $tanda = TANDA_RIWAYAT;
        return [
            'judul'  => 'Transaksi',
            'dari'   => 'transaksi t',
            'syarat' => $syarat,
            'waktu'  => 't.datetime_transaksi',
            'id'     => 't.id_transaksi',
            'select' => "t.id_transaksi, t.kategori_transaksi AS kategori, t.datetime_transaksi, t.kode_transaksi, t.nomor_faktur, t.nama_supplier,
                {$tanda} * " . DISKON_RIWAYAT . " AS diskon, {$tanda} * " . PPN_TRANSAKSI . " AS ppn, {$tanda} * CAST(t.jumlah AS SIGNED) AS jumlah,
                {$tanda} * CAST(t.pembayaran AS SIGNED) AS dibayar, {$tanda} * CAST(t.selisih AS SIGNED) AS sisa, t.status",
            'kolom'  => array_diff_key([
                'datetime_transaksi' => ['Tanggal', 20, 'waktu'],
                'kode_transaksi'     => ['Kode', 22, 'kode'],
                'kategori'           => ['Kategori', 18, 'kategori'],
                'nomor_faktur'       => ['Nomor Faktur', 22, 'teks', true],
                'nama_supplier'      => ['Supplier', 28, 'teks'],
                'diskon'             => ['Diskon', 16, 'rupiah'],
                'ppn'                => ['PPN', 16, 'rupiah'],
                'jumlah'             => ['Jumlah', 18, 'rupiah'],
                'dibayar'            => ['Dibayar', 18, 'rupiah'],
                'sisa'               => ['Sisa', 18, 'rupiah'],
                'status'             => ['Status', 12, 'status']
            ], array_flip($tanpa))
        ];
    }

    // Tab berisi setiap barang pada transaksi penjualan atau pembelian.
    // $judulPihak diisi jika riwayatnya milik satu barang: nama barang diganti dengan nama member atau supplier.
    function TabBarang($judul, $syarat, $tanpa = [], $judulPihak = null) {
        $tanda = TANDA_RIWAYAT;
        array_push($tanpa, ...($judulPihak === null ? ['pihak', 'no_batch', 'jumlah_utama'] : ['kode_barang', 'nama_barang']));
        return [
            'judul'  => $judul,
            'dari'   => 'transaksi t JOIN transaksi_rincian r ON r.id_transaksi = t.id_transaksi',
            'syarat' => $syarat,
            'waktu'  => 't.datetime_transaksi',
            'id'     => 'r.id_transaksi_rincian',
            'select' => "t.id_transaksi, t.kategori_transaksi AS kategori, t.datetime_transaksi, t.kode_transaksi, t.nomor_faktur, r.kode_barang, r.nama_barang, r.harga,
                COALESCE(t.nama_supplier, t.nama_anggota, IF(t.kategori_transaksi LIKE '%Penjualan', 'Umum', NULL)) AS pihak,
                (SELECT bb.no_batch FROM barang_bacth bb WHERE bb.id_barang_bacth = r.id_barang_bacth) AS no_batch,
                {$tanda} * ROUND(r.qty * r.konversi, 2) AS jumlah_utama, {$tanda} * r.qty AS qty, r.satuan, {$tanda} * r.diskon_rp AS diskon, {$tanda} * r.total AS total, {$tanda} * r.ppn_rp AS ppn",
            'kolom'  => array_diff_key([
                'datetime_transaksi' => ['Tanggal', 20, 'waktu'],
                'kode_transaksi'     => ['Kode', 22, 'kode'],
                'kategori'           => ['Kategori', 18, 'kategori'],
                'nomor_faktur'       => ['Nomor Faktur', 22, 'teks', true],
                'kode_barang'        => ['Kode Barang', 18, 'teks', true],
                'nama_barang'        => ['Barang', 34, 'teks'],
                'pihak'              => [$judulPihak, 28, 'teks'],
                'no_batch'           => ['Kode Batch', 18, 'teks', true],
                'harga'              => ['Harga', 16, 'rupiah'],
                'qty'                => ['Qty', 10, 'qty'],
                'satuan'             => ['Satuan', 12, 'label'],
                'jumlah_utama'       => ['Qty Satuan Utama', 18, 'qty', true],
                'diskon'             => ['Diskon', 16, 'rupiah'],
                'total'              => ['Total', 18, 'rupiah'],
                'ppn'                => ['PPN', 16, 'rupiah', true]
            ], array_flip($tanpa))
        ];
    }

    // Menjalankan query ringkasan; $sql memakai satu tanda tanya untuk id data
    function AmbilRingkasan($Conn, $sql, $id) {
        $stmt = $Conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return array_map('floatval', $data);
    }

    // Kartu jumlah transaksi beserta keterangan jumlah retur
    function KartuJumlahTransaksi($data) {
        return ['Jumlah Transaksi', 'angka', $data['transaksi'], $data['retur'] > 0 ? 'dan ' . TampilNilai('angka', $data['retur']) . ' retur' : ''];
    }

    // Membaca pengaturan riwayat sebuah halaman; null jika halamannya tidak memiliki riwayat
    function AmbilRiwayat($halaman) {
        return is_string($halaman) && isset(DAFTAR_RIWAYAT[$halaman]) ? include __DIR__ . '/_Riwayat' . DAFTAR_RIWAYAT[$halaman] . '.php' : null;
    }

    // Menghapus kolom yang memerlukan izin tambahan, misalnya saldo kas, jika user tidak memiliki izinnya
    function TerapkanIzinRiwayat($Conn, $id_akses, $riwayat) {
        $riwayat['lengkap'] = !isset($riwayat['izinTambahan']) || IjinAksesSaya($Conn, $id_akses, $riwayat['izinTambahan']) === 'Ada';
        if (!$riwayat['lengkap']) {
            foreach ($riwayat['tab'] as $nama => $tab) {
                $riwayat['tab'][$nama]['kolom'] = array_diff_key($tab['kolom'], array_flip($riwayat['kolomTambahan'][$nama] ?? []));
            }
        }
        return $riwayat;
    }

    // Menyiapkan satu tab agar dapat dibaca oleh fungsi rincian laporan; id data menjadi bagian dari syarat
    function TabRiwayat($riwayat, $nama) {
        $tab = $riwayat['tab'][$nama];
        $tab['syarat'] .= ' AND ' . $riwayat['kunci'] . ' = ' . (int)$riwayat['data'][$riwayat['kolomId']];
        return ['judul' => $riwayat['judul'], 'rentang' => SEMUA_WAKTU, 'rincian' => $tab];
    }

    // Kartu ringkasan: [judul, jenis nilai, nilai, keterangan]. Pengaturan menerima id, izin tambahan, dan data induknya.
    function RingkasanRiwayat($Conn, $riwayat) {
        try {
            return $riwayat['ringkasan']($Conn, (int)$riwayat['data'][$riwayat['kolomId']], $riwayat['lengkap'], $riwayat['data']);
        } catch (Throwable $e) {
            PesanErrorServer('Ringkasan ' . $riwayat['judul'], $e);
        }
    }

    // Judul lengkap, misalnya Riwayat Transaksi Member Rina
    function JudulRiwayat($riwayat) {
        return $riwayat['judul'] . ' ' . $riwayat['data'][$riwayat['kolomNama']];
    }

    // Mengirim seluruh tab ke satu file Excel; data dalam jumlah besar dikirim sebagai CSV berisi tab yang sedang dibuka
    function KirimExportRiwayat($Conn, $riwayat, $tabAktif) {
        $judul    = JudulRiwayat($riwayat);
        $namaFile = trim(preg_replace('/[^A-Za-z0-9]+/', '-', $judul), '-');
        $catatan  = 'Semua waktu, data per ' . WaktuLokal('d/m/Y H:i T');
        $kartu    = RingkasanRiwayat($Conn, $riwayat);

        // Lepaskan sesi dan batas waktu agar halaman lain tetap dapat dibuka selama export berjalan
        session_write_close();
        set_time_limit(0);

        try {
            $jumlah = 0;
            foreach (array_keys($riwayat['tab']) as $nama) {
                $jumlah += JumlahRincian($Conn, ...QueryRincian(TabRiwayat($riwayat, $nama)));
            }
            if ($jumlah === 0) {
                PesanGagal('Belum ada transaksi yang dapat diexport.');
            }
            if ($jumlah <= BATAS_EXCEL_LOG) {
                $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
                foreach (array_keys($riwayat['tab']) as $urutan => $nama) {
                    $query = QueryRincian(TabRiwayat($riwayat, $nama));
                    $sheet = $urutan === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();

                    // Judul dan ringkasan ditulis di atas tabel; teks tidak dijalankan sebagai rumus
                    $teks = \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING;
                    $sheet->setCellValueExplicit('A1', $judul, $teks);
                    $sheet->setCellValueExplicit('A2', $query[0]['judul'] . '. ' . $catatan, $teks);
                    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                    $baris = 3;
                    foreach ($kartu as [$label, $jenis, $nilai]) {
                        $sheet->setCellValueExplicit([2, $baris], $label, $teks);
                        $sheet->setCellValue([3, $baris], $nilai);
                        $sheet->getStyle([3, $baris])->getNumberFormat()->setFormatCode(FormatExcel($jenis));
                        $sheet->getStyle([3, $baris++])->getAlignment()->setHorizontal('left');
                    }
                    TulisSheet($sheet, $query[0]['judul'], KolomExport($query[0]), BacaRincian($Conn, ...$query), $baris + 1);
                }
                $spreadsheet->setActiveSheetIndex(0);
                $isiFile = SusunExcel($spreadsheet);
            }
        } catch (Throwable $e) {
            PesanErrorServer('Export ' . $riwayat['judul'], $e);
        }
        if (isset($isiFile)) {
            KirimExcel($isiFile, $namaFile . '.xlsx');
        }
        $query = QueryRincian(TabRiwayat($riwayat, $tabAktif));
        KirimCsv($namaFile . '-' . str_replace(' ', '-', $query[0]['judul']), KolomExport($query[0]), BacaRincian($Conn, ...$query), [$judul, $query[0]['judul'] . '. ' . $catatan]);
    }
?>
