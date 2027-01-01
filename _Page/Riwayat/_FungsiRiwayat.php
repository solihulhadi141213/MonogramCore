<?php
    // Berkas pendukung: riwayat transaksi sebuah data master. Tabel dan export memakai fungsi laporan.
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include_once __DIR__ . "/../Laporan/_FungsiLaporan.php";

    // Halaman yang memiliki riwayat; setiap jenis memiliki berkas pengaturan _Riwayat<jenis>.php
    const DAFTAR_RIWAYAT = ['Anggota' => 'Member'];

    // Riwayat selalu memuat semua waktu
    const SEMUA_WAKTU = ['1000-01-01 00:00:00', '9999-12-31 23:59:59'];

    // Membaca pengaturan riwayat sebuah halaman; null jika halamannya tidak memiliki riwayat
    function AmbilRiwayat($halaman) {
        return is_string($halaman) && isset(DAFTAR_RIWAYAT[$halaman]) ? include __DIR__ . '/_Riwayat' . DAFTAR_RIWAYAT[$halaman] . '.php' : null;
    }

    // Menyiapkan satu tab agar dapat dibaca oleh fungsi rincian laporan; id data menjadi bagian dari syarat
    function TabRiwayat($riwayat, $nama) {
        $tab = $riwayat['tab'][$nama];
        $tab['syarat'] .= ' AND ' . $riwayat['kunci'] . ' = ' . (int)$riwayat['data'][$riwayat['kolomId']];
        return ['judul' => $riwayat['judul'], 'rentang' => SEMUA_WAKTU, 'rincian' => $tab];
    }

    // Kartu ringkasan: [judul, jenis nilai, nilai, keterangan]
    function RingkasanRiwayat($Conn, $riwayat) {
        try {
            return $riwayat['ringkasan']($Conn, (int)$riwayat['data'][$riwayat['kolomId']]);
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
