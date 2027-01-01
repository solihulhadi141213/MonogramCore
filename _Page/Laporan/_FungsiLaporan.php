<?php
    // Berkas pendukung: fungsi bersama seluruh laporan. Dimuat setelah _FungsiAkses.php karena memakai Esc() dan PesanGagal().
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include_once __DIR__ . "/../Aktivitas/_FungsiAktivitas.php";
    include_once __DIR__ . "/../Kas/_FungsiKas.php";

    // Laporan yang tersedia; setiap nama memiliki berkas pengaturan _Page/<nama>/_<nama>.php
    const DAFTAR_LAPORAN = ['RekapBiayaOperasional', 'RekapPembelian', 'LaporanPembelianBarang', 'RekapPenjualan', 'LaporanKas', 'LaporanEstimasiLaba', 'LaporanLabaRugi', 'LaporanUtangPiutang'];

    // Halaman detail setiap kategori transaksi beserta izin membukanya
    const DETAIL_TRANSAKSI = [
        'Biaya Operasional' => ['TransaksiOperasional', 'Daftar Transaksi Operasional', 'Detail Transaksi Operasional'],
        'Pembelian'         => ['Pembelian', 'Daftar Pembelian', 'Detail Pembelian'],
        'Retur Pembelian'   => ['Pembelian', 'Daftar Pembelian', 'Detail Pembelian'],
        'Penjualan'         => ['Penjualan', 'Daftar Penjualan', 'Detail Penjualan'],
        'Retur Penjualan'   => ['Penjualan', 'Daftar Penjualan', 'Detail Penjualan'],
        'Mutasi Kas'        => ['MutasiKas', 'Daftar Mutasi Kas', 'Detail Mutasi Kas'],
        'Saldo Awal'        => ['MutasiKas', 'Daftar Mutasi Kas', 'Detail Mutasi Kas']
    ];

    // Membaca pengaturan satu laporan; null jika namanya tidak dikenal
    function AmbilLaporan($nama) {
        return is_string($nama) && in_array($nama, DAFTAR_LAPORAN, true) ? include __DIR__ . "/../{$nama}/_{$nama}.php" : null;
    }

    // Membagi tahun menjadi 12 bulan atau bulan menjadi tanggal; batasnya mengikuti zona waktu user
    function SusunPeriode($waktu) {
        $tahunan = strlen($waktu) === 4;
        $banyak  = $tahunan ? 12 : (int)(new DateTime($waktu . '-01'))->format('t');
        $periode = [];
        for ($i = 1; $i <= $banyak; $i++) {
            $bagian    = sprintf('%s-%02d', $waktu, $i);
            $periode[] = [
                'waktu'   => $bagian,
                'label'   => $tahunan ? NAMA_BULAN_LOG[$i - 1] : TeksWaktuLog($bagian),
                'sumbu'   => $tahunan ? substr(NAMA_BULAN_LOG[$i - 1], 0, 3) : (string)$i,
                'rentang' => RentangUtc($bagian)
            ];
        }
        return $periode;
    }

    // Menjalankan satu query untuk setiap periode. Query memakai dua tanda tanya: awal dan akhir periode.
    function HitungPerPeriode($Conn, $sql, $periode) {
        $hasil = [];
        $stmt  = $Conn->prepare($sql);
        foreach ($periode as $bagian) {
            $stmt->execute($bagian['rentang']);
            $hasil[] = array_map('floatval', $stmt->get_result()->fetch_assoc());
        }
        $stmt->close();
        return $hasil;
    }

    // PPN satu transaksi; bernilai 0 jika tidak memakai PPN
    const PPN_TRANSAKSI = "COALESCE((SELECT SUM(p.ppn_rp) FROM transaksi_ppn p WHERE p.id_transaksi = t.id_transaksi), 0)";

    // Menghitung pembelian atau penjualan beserta returnya; retur dihitung pada tanggal retur
    function HitungJualBeli($Conn, $periode, $kategori) {
        return HitungPerPeriode($Conn, "SELECT transaksi, jumlah, retur, jumlah - retur AS bersih, ppn FROM (
            SELECT COALESCE(SUM(t.kategori_transaksi = '{$kategori}'), 0) AS transaksi,
                COALESCE(SUM(IF(t.kategori_transaksi = '{$kategori}', CAST(t.jumlah AS SIGNED), 0)), 0) AS jumlah,
                COALESCE(SUM(IF(t.kategori_transaksi = '{$kategori}', 0, CAST(t.jumlah AS SIGNED))), 0) AS retur,
                COALESCE(SUM(IF(t.kategori_transaksi = '{$kategori}', 1, -1) * " . PPN_TRANSAKSI . "), 0) AS ppn
            FROM transaksi t WHERE t.kategori_transaksi IN ('{$kategori}', 'Retur {$kategori}') AND t.datetime_transaksi >= ? AND t.datetime_transaksi < ?) x", $periode);
    }

    // Rincian pembelian atau penjualan; nilai retur ditulis minus sehingga jumlahnya sama dengan nilai bersih
    function RincianJualBeli($kategori, $judulPihak, $kolomPihak) {
        $tanda = "IF(t.kategori_transaksi = '{$kategori}', 1, -1)";
        return [
            'dari'   => 'transaksi t',
            'syarat' => "t.kategori_transaksi IN ('{$kategori}', 'Retur {$kategori}')",
            'waktu'  => 't.datetime_transaksi',
            'id'     => 't.id_transaksi',
            'select' => "t.id_transaksi, t.kategori_transaksi AS kategori, t.datetime_transaksi, t.kode_transaksi, {$kolomPihak} AS pihak, {$tanda} * CAST(t.jumlah AS SIGNED) AS jumlah, {$tanda} * " . PPN_TRANSAKSI . ' AS ppn, t.status',
            'kolom'  => [
                'datetime_transaksi' => ['Tanggal', 20, 'waktu'],
                'kode_transaksi'     => ['Kode', 22, 'kode'],
                'kategori'           => ['Kategori', 18, 'label'],
                'pihak'              => [$judulPihak, 28, 'teks'],
                'jumlah'             => ['Jumlah', 18, 'rupiah'],
                'ppn'                => ['PPN', 18, 'rupiah'],
                'status'             => ['Status', 12, 'status']
            ]
        ];
    }

    // Setiap barang yang dijual atau diretur; x berisi kondisi barang retur.
    // Nilai retur minus dan tidak termasuk PPN. Barang rusak tidak kembali ke stok, sehingga harga pokoknya tidak dikurangi.
    const SUMBER_JUAL = 'transaksi t JOIN transaksi_rincian r ON r.id_transaksi = t.id_transaksi LEFT JOIN transaksi_retur x ON x.id_transaksi_retur = t.id_transaksi';
    const SYARAT_JUAL = "t.kategori_transaksi IN ('Penjualan', 'Retur Penjualan')";
    const NILAI_JUAL  = "IF(t.kategori_transaksi = 'Penjualan', 1, -1) * r.total";
    const NILAI_POKOK = "CASE WHEN t.kategori_transaksi = 'Penjualan' THEN 1 WHEN x.kondisi_barang = 'Rusak' THEN 0 ELSE -1 END * ROUND(COALESCE(r.harga_beli, 0) * r.qty * r.konversi)";

    // Menghitung penjualan bersih, harga pokok, dan laba penjualan
    function HitungLabaJual($Conn, $periode) {
        return HitungPerPeriode($Conn, "SELECT bersih, pokok, bersih - pokok AS laba FROM (
            SELECT COALESCE(SUM(" . NILAI_JUAL . "), 0) AS bersih, COALESCE(SUM(" . NILAI_POKOK . "), 0) AS pokok
            FROM " . SUMBER_JUAL . " WHERE " . SYARAT_JUAL . " AND t.datetime_transaksi >= ? AND t.datetime_transaksi < ?) h", $periode);
    }

    // Menghitung isi tabel rekap beserta baris total
    function HitungLaporan($Conn, $laporan, $periode) {
        try {
            // Seluruh query membaca data pada saat yang sama agar angkanya tidak berbeda
            $Conn->begin_transaction(MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT);
            $baris    = $laporan['hitung']($Conn, $periode);
            $tambahan = isset($laporan['tambahan']) ? $laporan['tambahan']($Conn, $periode) : '';
            $Conn->commit();
        } catch (Throwable $e) {
            $Conn->rollback();
            PesanErrorServer($laporan['judul'], $e);
        }
        $total = [];
        foreach ($laporan['kolom'] as $nama => $kolom) {
            $total[$nama] = array_sum(array_column($baris, $nama));
        }
        return [$baris, isset($laporan['total']) ? $laporan['total']($baris, $total) : $total, $tambahan];
    }

    // Menampilkan nilai sesuai jenis kolomnya
    function TampilNilai($jenis, $nilai) {
        if ($jenis === 'persen') {
            return $nilai === null ? '-' : number_format($nilai, 1, ',', '.') . '%';
        }
        if ($jenis === 'qty') {
            // Jumlah barang dapat berupa pecahan; angka nol di belakang koma tidak ditampilkan
            return rtrim(rtrim(number_format((float)$nilai, 2, ',', '.'), '0'), ',');
        }
        return $jenis === 'rupiah' ? TampilJumlahKas($nilai) : number_format((float)$nilai, 0, ',', '.');
    }

    // Mengirim grafik, kartu ringkasan, dan tabel rekap (JSON)
    function KirimDataLaporan($Conn, $laporan) {
        $waktu = AmbilWaktuLog();
        if (strlen($waktu) > 7) {
            PesanGagal('Periode tidak valid.');
        }
        $periode = SusunPeriode($waktu);
        [$baris, $total, $tambahan] = HitungLaporan($Conn, $laporan, $periode);

        // Baris tabel; nama periode berupa tombol agar dapat dibuka dengan keyboard
        $html = '';
        foreach ($periode as $i => $bagian) {
            $html .= '<tr class="baris-laporan" data-waktu="' . $bagian['waktu'] . '" data-judul="' . $bagian['label'] . '">'
                . '<td class="text-nowrap"><button type="button" class="btn btn-link p-0 text-decoration-underline fw-semibold">' . $bagian['label'] . '</button></td>';
            foreach ($laporan['kolom'] as $nama => [, $jenis]) {
                $html .= '<td class="text-end text-nowrap">' . TampilNilai($jenis, $baris[$i][$nama]) . '</td>';
            }
            $html .= '</tr>';
        }
        $kaki = '<tr><th class="fw-bold">Total</th>';
        foreach ($laporan['kolom'] as $nama => [, $jenis]) {
            $kaki .= '<th class="text-end text-nowrap fw-bold">' . TampilNilai($jenis, $total[$nama]) . '</th>';
        }

        header('Content-Type: application/json');
        echo json_encode([
            'waktu'  => $waktu,
            'label'  => (strlen($waktu) === 4 ? 'Periode Tahun ' : 'Periode ') . TeksWaktuLog($waktu) . ($laporan['keterangan'] ?? ''),
            'sumbu'  => array_column($periode, 'sumbu'),
            'grafik' => array_map(fn($nama) => ['name' => $laporan['kolom'][$nama][0], 'data' => array_column($baris, $nama)], array_keys($laporan['grafik'])),
            'kartu'  => array_map(fn($nama) => TampilNilai($laporan['kolom'][$nama][1], $total[$nama]), $laporan['kartu']),
            'html'   => $html,
            'kaki'   => $kaki . '</tr>',
            'tambahan' => $tambahan
        ]);
    }

    // Menyusun query rincian satu periode; dipakai bersama oleh tabel modal dan export.
    // Riwayat transaksi mengisi rentang sendiri karena menampilkan semua waktu.
    function QueryRincian($laporan) {
        $rincian = $laporan['rincian'];
        $syarat  = "{$rincian['syarat']} AND {$rincian['waktu']} >= ? AND {$rincian['waktu']} < ?";
        return [$rincian, $syarat, $laporan['rentang'] ?? RentangUtc(AmbilWaktuLog())];
    }

    // Menghitung jumlah baris rincian
    function JumlahRincian($Conn, $rincian, $syarat, $isi) {
        $stmt = $Conn->prepare("SELECT COUNT(*) AS jumlah FROM {$rincian['dari']} WHERE {$syarat}");
        $stmt->execute($isi);
        $jumlah = (int)$stmt->get_result()->fetch_assoc()['jumlah'];
        $stmt->close();
        return $jumlah;
    }

    // Menampilkan satu sel rincian; kode menjadi tautan jika user boleh membuka detail transaksinya
    function TampilSel($Conn, $id_akses, $jenis, $nilai, $data) {
        static $izin = [];
        if ($jenis === 'kode') {
            $detail = DETAIL_TRANSAKSI[$data['kategori']] ?? null;
            if ($detail === null) {
                return Esc($nilai);
            }
            $izin[$data['kategori']] ??= IjinAksesSaya($Conn, $id_akses, $detail[1]) === 'Ada' && IjinAksesSaya($Conn, $id_akses, $detail[2]) === 'Ada';
            return $izin[$data['kategori']] ? '<a href="index.php?Page=' . $detail[0] . '&detail=' . (int)$data['id_transaksi'] . '" target="_blank" class="text text-decoration-underline fw-semibold">' . Esc($nilai) . '</a>' : Esc($nilai);
        }
        if ($jenis === 'waktu') {
            return Esc(UtcKeLokal($nilai, 'd/m/Y H:i T'));
        }
        if ($jenis === 'tanggal') {
            return $nilai === null ? '-' : date('d/m/Y', strtotime($nilai));
        }
        if ($jenis === 'tempo') {
            // Penanda hanya untuk transaksi yang belum lunas dan sudah melewati tanggal temponya
            return $nilai === null ? '-' : date('d/m/Y', strtotime($nilai)) . ($data['sisa'] > 0 && $nilai < WaktuLokal('Y-m-d') ? '<br><span class="badge bg-dark">Lewat Tempo</span>' : '');
        }
        if ($jenis === 'status') {
            return '<span class="badge ' . (['Lunas' => 'bg-success', 'Utang' => 'bg-danger'][$nilai] ?? 'bg-warning text-dark') . '">' . Esc($nilai) . '</span>';
        }
        if ($jenis === 'kategori' && str_starts_with($nilai, 'Retur')) {
            return '<span class="badge bg-danger">' . Esc($nilai) . '</span>';
        }
        if ($jenis === 'qty' && $nilai < 0) {
            return '<span class="text-danger">' . TampilNilai($jenis, $nilai) . '</span>';
        }
        return in_array($jenis, ['teks', 'label', 'kategori'], true) ? Esc((string)$nilai === '' ? '-' : $nilai) : TampilNilai($jenis, $nilai);
    }

    // Kolom rincian yang tampil pada modal; elemen keempat bernilai true berarti kolom hanya untuk export
    function KolomTampil($rincian) {
        return array_filter($rincian['kolom'], fn($kolom) => empty($kolom[3]));
    }

    // Mengirim 10 baris rincian berikutnya beserta penanda posisi untuk pengambilan selanjutnya (JSON)
    function KirimRincianLaporan($Conn, $laporan, $id_akses) {
        [$rincian, $syarat, $isi] = QueryRincian($laporan);
        $nomor  = is_string($_POST['nomor'] ?? null) ? max(0, (int)$_POST['nomor']) : 0;
        $posisi = is_string($_POST['posisi'] ?? null) ? $_POST['posisi'] : '';
        if ($posisi !== '' && !preg_match('/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})_(\d{1,10})$/D', $posisi, $bagian)) {
            PesanGagal('Posisi data tidak valid.');
        }

        try {
            // Jumlah seluruh data cukup dihitung sekali saat modal dibuka
            $hasil = $posisi === '' ? ['jumlah' => JumlahRincian($Conn, $rincian, $syarat, $isi)] : [];
            if ($posisi === '') {
                $hasil['csv'] = $hasil['jumlah'] > BATAS_EXCEL_LOG;
            } else {
                // Lanjutkan setelah baris terakhir yang tampil, sehingga data baru tidak menyebabkan baris ganda
                $syarat .= " AND {$rincian['waktu']} <= ? AND ({$rincian['waktu']} < ? OR {$rincian['id']} < ?)";
                array_push($isi, $bagian[1], $bagian[1], $bagian[2]);
            }

            // Ambil satu baris lebih banyak untuk mengetahui apakah masih ada data berikutnya
            $stmt = $Conn->prepare("SELECT {$rincian['waktu']} AS waktu_urut, {$rincian['id']} AS id_urut, {$rincian['select']} FROM {$rincian['dari']}
                WHERE {$syarat} ORDER BY {$rincian['waktu']} DESC, {$rincian['id']} DESC LIMIT " . (BATAS_BARIS_LOG + 1));
            $stmt->execute($isi);
            $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        } catch (Throwable $e) {
            PesanErrorServer('Rincian ' . $laporan['judul'], $e);
        }

        $lanjut = count($daftar) > BATAS_BARIS_LOG;
        $daftar = array_slice($daftar, 0, BATAS_BARIS_LOG);
        $akhir  = end($daftar);
        $html   = '';
        foreach ($daftar as $data) {
            $html .= '<tr><td class="text-center">' . ++$nomor . '</td>';
            foreach (KolomTampil($rincian) as $nama => [, , $jenis]) {
                $html .= '<td class="' . KelasKolom($jenis) . '">' . TampilSel($Conn, $id_akses, $jenis, $data[$nama], $data) . '</td>';
            }
            $html .= '</tr>';
        }
        header('Content-Type: application/json');
        echo json_encode($hasil + [
            'html'   => $html,
            'nomor'  => $nomor,
            'posisi' => $lanjut ? $akhir['waktu_urut'] . '_' . $akhir['id_urut'] : ''
        ]);
    }

    // Angka rata kanan; waktu, kode, dan label pendek tidak dipotong menjadi beberapa baris
    function KelasKolom($jenis) {
        return in_array($jenis, ['rupiah', 'angka', 'qty'], true) ? 'text-end text-nowrap' : ($jenis === 'teks' ? 'text-break' : 'text-nowrap');
    }

    // Format sel Excel untuk setiap jenis kolom; kosong berarti teks
    function FormatExcel($jenis) {
        return ['rupiah' => '#,##0', 'angka' => '#,##0', 'qty' => 'General', 'persen' => '0.0"%"', 'tempo' => 'dd/mm/yyyy', 'tanggal' => 'dd/mm/yyyy', 'waktu' => 'dd/mm/yyyy hh:mm'][$jenis] ?? '';
    }

    // Mengirim tabel rekap ke Excel beserta baris total; memerlukan _FungsiExcel.php
    function KirimExportRekap($Conn, $laporan) {
        $waktu = AmbilWaktuLog();
        if (strlen($waktu) > 7) {
            PesanGagal('Periode tidak valid.');
        }
        $periode         = SusunPeriode($waktu);
        [$baris, $total] = HitungLaporan($Conn, $laporan, $periode);

        $kolom = ['label' => [strlen($waktu) === 4 ? 'Bulan' : 'Tanggal', 22, '']];
        foreach ($laporan['kolom'] as $nama => [$judul, $jenis]) {
            $kolom[$nama] = [$judul . ($jenis === 'rupiah' ? ' (Rp)' : ''), 22, FormatExcel($jenis)];
        }
        try {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet       = $spreadsheet->getActiveSheet();
            TulisSheet($sheet, 'Rekap', $kolom, array_map(fn($bagian, $isi) => $isi + $bagian, $periode, $baris));

            // Baris total ditulis di bawah data
            $akhir = count($periode) + 2;
            $sheet->setCellValue([2, $akhir], 'Total');
            $nomor = 3;
            foreach ($laporan['kolom'] as $nama => [, $jenis]) {
                $sheet->setCellValue([$nomor, $akhir], $total[$nama]);
                $sheet->getStyle([$nomor++, $akhir])->getNumberFormat()->setFormatCode(FormatExcel($jenis));
            }
            $sheet->getStyle("{$akhir}:{$akhir}")->getFont()->setBold(true);
            $isiFile = SusunExcel($spreadsheet);
        } catch (Throwable $e) {
            PesanErrorServer('Export ' . $laporan['judul'], $e);
        }
        KirimExcel($isiFile, $laporan['file'] . '-' . $waktu . '.xlsx');
    }

    // Menyusun kolom export dari kolom rincian
    function KolomExport($rincian) {
        $zona  = WaktuLokal('T');
        $kolom = [];
        foreach ($rincian['kolom'] as $nama => [$judul, $lebar, $jenis]) {
            $kolom[$nama] = [$judul . ($jenis === 'rupiah' ? ' (Rp)' : ($jenis === 'waktu' ? " ({$zona})" : '')), $lebar, FormatExcel($jenis)];
        }
        return $kolom;
    }

    // Membaca seluruh rincian satu per satu tanpa menampung seluruh hasil query
    function BacaRincian($Conn, $rincian, $syarat, $isi) {
        $stmt = $Conn->prepare("SELECT {$rincian['select']} FROM {$rincian['dari']} WHERE {$syarat} ORDER BY {$rincian['waktu']} DESC, {$rincian['id']} DESC");
        $stmt->execute($isi);
        $nilai = [];
        foreach ($stmt->result_metadata()->fetch_fields() as $kolomHasil) {
            $nilai[$kolomHasil->name] = null;
            $sel[] = &$nilai[$kolomHasil->name];
        }
        $stmt->bind_result(...$sel);
        while ($stmt->fetch()) {
            $data = [];
            foreach ($rincian['kolom'] as $nama => [, , $jenis]) {
                $data[$nama] = $jenis === 'waktu' ? UtcKeLokal($nilai[$nama], 'Y-m-d H:i:s') : $nilai[$nama];
            }
            yield $data;
        }
        $stmt->close();
    }

    // Mengirim data sebagai CSV langsung dari database; $judul berisi baris teks di atas tabel
    function KirimCsv($namaFile, $kolom, $daftar, $judul = []) {
        // Pemisah titik koma mengikuti Excel berbahasa Indonesia; BOM menandai teks UTF-8
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $namaFile . '.csv"');
        header('Cache-Control: max-age=0');
        // Teks yang diawali tanda rumus diberi petik agar tidak dijalankan oleh Excel
        $teks     = fn($nilai) => preg_match('/^[=+\-@\t\r]/', (string)$nilai) ? "'" . $nilai : $nilai;
        $keluaran = fopen('php://output', 'w');
        fwrite($keluaran, "\xEF\xBB\xBF");
        foreach ($judul as $baris) {
            fputcsv($keluaran, [$teks($baris)], ';', '"', '');
        }
        fputcsv($keluaran, array_merge(['No'], array_column($kolom, 0)), ';', '"', '');
        $no = 0;
        try {
            foreach ($daftar as $data) {
                $sel = [++$no];
                foreach ($kolom as $nama => [, , $format]) {
                    $sel[] = $format === '' ? $teks($data[$nama]) : $data[$nama];
                }
                fputcsv($keluaran, $sel, ';', '"', '');
            }
        } catch (Throwable $e) {
            error_log('Export CSV laporan: ' . $e->getMessage());
            fputcsv($keluaran, ['File tidak lengkap karena terjadi kesalahan. Silakan export ulang.'], ';', '"', '');
        }
        exit;
    }

    // Mengirim seluruh rincian satu periode; data dalam jumlah besar dikirim sebagai CSV
    function KirimExportRincian($Conn, $laporan) {
        [$rincian, $syarat, $isi] = QueryRincian($laporan);
        $namaFile = $laporan['file'] . '-Rincian-' . $_POST['waktu'];
        $kolom    = KolomExport($rincian);

        // Lepaskan sesi dan batas waktu agar halaman lain tetap dapat dibuka selama export berjalan
        session_write_close();
        set_time_limit(0);

        try {
            $jumlah = JumlahRincian($Conn, $rincian, $syarat, $isi);
            if ($jumlah === 0) {
                PesanGagal('Tidak ada data pada periode ini.');
            }
            if ($jumlah <= BATAS_EXCEL_LOG) {
                $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
                TulisSheet($spreadsheet->getActiveSheet(), 'Rincian', $kolom, BacaRincian($Conn, $rincian, $syarat, $isi));
                $isiFile = SusunExcel($spreadsheet);
            }
        } catch (Throwable $e) {
            PesanErrorServer('Export rincian ' . $laporan['judul'], $e);
        }
        if (isset($isiFile)) {
            KirimExcel($isiFile, $namaFile . '.xlsx');
        }
        KirimCsv($namaFile, $kolom, BacaRincian($Conn, $rincian, $syarat, $isi));
    }
?>
