<?php
    // Berkas pendukung: fungsi bersama Log Aktivitas. Tidak dapat dibuka langsung dari browser.
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Jumlah baris setiap kali tabel digulir
    const BATAS_BARIS_LOG = 10;

    // Export di atas jumlah ini dikirim sebagai CSV karena Excel disusun seluruhnya di memori server
    const BATAS_EXCEL_LOG = 5000;

    const NAMA_BULAN_LOG = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    // Mengubah tahun (Y), bulan (Y-m), atau tanggal (Y-m-d) menjadi teks, misalnya "5 Januari 2027"
    function TeksWaktuLog($waktu) {
        $bagian = array_map('intval', explode('-', $waktu));
        $teks   = isset($bagian[2]) ? $bagian[2] . ' ' : '';
        $teks  .= isset($bagian[1]) ? NAMA_BULAN_LOG[$bagian[1] - 1] . ' ' : '';
        return $teks . $bagian[0];
    }

    // Membaca waktu dari request dan memastikan tahun, bulan, serta tanggalnya benar
    function AmbilWaktuLog() {
        $waktu = is_string($_POST['waktu'] ?? null) ? $_POST['waktu'] : '';
        if (!preg_match('/^20\d{2}(-\d{2}){0,2}$/D', $waktu) || RentangUtc($waktu) === null) {
            PesanGagal('Periode tidak valid.');
        }
        return $waktu;
    }

    // Menyusun syarat pencarian dari waktu, user, dan kategori; hasilnya dipakai bersama oleh tabel dan export.
    // $milik berisi id_akses pada Profil Saya; data dibatasi pada user tersebut dan ID dari request diabaikan.
    function SyaratLog($milik) {
        $syarat = ['l.datetime_log >= ?', 'l.datetime_log < ?'];
        $isi    = RentangUtc(AmbilWaktuLog());
        if ($milik !== null) {
            $syarat[] = 'l.id_akses = ?';
            $isi[]    = $milik;
        } elseif (($_POST['id_akses'] ?? '') !== '') {
            if (!is_string($_POST['id_akses']) || !ctype_digit($_POST['id_akses'])) {
                PesanGagal('User tidak valid.');
            }
            $syarat[] = 'l.id_akses = ?';
            $isi[]    = $_POST['id_akses'];
        }
        if (($_POST['kategori'] ?? '') !== '') {
            if (!is_string($_POST['kategori'])) {
                PesanGagal('Kategori tidak valid.');
            }
            $syarat[] = 'l.kategori_log = ?';
            $isi[]    = $_POST['kategori'];
        }
        return [implode(' AND ', $syarat), $isi];
    }

    // Menghitung jumlah log sesuai syarat
    function JumlahLog($Conn, $syarat, $isi) {
        $stmt = $Conn->prepare("SELECT COUNT(*) AS jumlah FROM log l WHERE {$syarat}");
        $stmt->execute($isi);
        $jumlah = (int)$stmt->get_result()->fetch_assoc()['jumlah'];
        $stmt->close();
        return $jumlah;
    }

    // Mengirim data grafik beserta daftar periode, user, dan kategori (JSON)
    function KirimDataLog($Conn, $milik = null) {
        $waktu = AmbilWaktuLog();
        if (strlen($waktu) > 7) {
            PesanGagal('Periode tidak valid.');
        }

        // Tahunan dibagi menjadi 12 bulan, sedangkan bulanan dibagi menjadi tanggal 1 sampai akhir bulan
        $tahunan = strlen($waktu) === 4;
        $banyak  = $tahunan ? 12 : (int)(new DateTime($waktu . '-01'))->format('t');

        try {
            // Seluruh query membaca data pada saat yang sama agar jumlah pada setiap card tidak berbeda
            $Conn->begin_transaction(MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT);

            // Batas setiap bulan atau tanggal mengikuti zona waktu user
            $periode = [];
            $stmt = $Conn->prepare("SELECT COUNT(*) AS jumlah, COUNT(DISTINCT id_akses) AS user FROM log WHERE datetime_log >= ? AND datetime_log < ?" . ($milik === null ? '' : ' AND id_akses = ?'));
            for ($i = 1; $i <= $banyak; $i++) {
                $bagian = sprintf('%s-%02d', $waktu, $i);
                $stmt->execute(array_merge(RentangUtc($bagian), $milik === null ? [] : [$milik]));
                $data = $stmt->get_result()->fetch_assoc();
                $periode[] = [
                    'waktu'  => $bagian,
                    'label'  => $tahunan ? NAMA_BULAN_LOG[$i - 1] : ($milik === null ? TeksWaktuLog($bagian) : date('d/m/Y', strtotime($bagian))),
                    'sumbu'  => $tahunan ? substr(NAMA_BULAN_LOG[$i - 1], 0, 3) : (string)$i,
                    'user'   => (int)$data['user'],
                    'jumlah' => (int)$data['jumlah']
                ];
            }
            $stmt->close();

            // Daftar user dan kategori hanya untuk halaman Log Aktivitas
            $lainnya = [];
            if ($milik === null) {
                // User tanpa aktivitas tetap ditampilkan pada urutan paling bawah
                $rentang = RentangUtc($waktu);
                $stmt = $Conn->prepare("SELECT a.id_akses AS id, a.nama_akses AS nama, a.email_akses AS email, COALESCE(j.jumlah, 0) AS jumlah
                    FROM akses a
                    LEFT JOIN (SELECT id_akses, COUNT(*) AS jumlah FROM log WHERE datetime_log >= ? AND datetime_log < ? GROUP BY id_akses) j ON j.id_akses = a.id_akses
                    ORDER BY jumlah DESC, a.nama_akses ASC, a.id_akses ASC");
                $stmt->execute($rentang);
                $lainnya['user'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();

                // Jumlah jenis aktivitas dihitung dari deskripsi yang berbeda
                $stmt = $Conn->prepare("SELECT kategori_log AS nama, COUNT(DISTINCT deskripsi_log) AS jenis, COUNT(*) AS jumlah
                    FROM log WHERE datetime_log >= ? AND datetime_log < ? GROUP BY kategori_log ORDER BY jumlah DESC, nama ASC");
                $stmt->execute($rentang);
                $lainnya['kategori'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();
            }
            $Conn->commit();
        } catch (Throwable $e) {
            $Conn->rollback();
            PesanErrorServer('Data log aktivitas', $e);
        }

        header('Content-Type: application/json');
        echo json_encode($lainnya + [
            'waktu'    => $waktu,
            'label'    => ($tahunan ? 'Periode Tahun ' : 'Periode ') . TeksWaktuLog($waktu),
            'jumlah'   => array_sum(array_column($periode, 'jumlah')),
            'periode'  => $periode
        ]);
    }

    // Mengirim 10 baris log berikutnya beserta penanda posisi untuk pengambilan selanjutnya (JSON)
    function KirimTabelLog($Conn, $milik = null) {
        [$syarat, $isi] = SyaratLog($milik);
        $nomor  = is_string($_POST['nomor'] ?? null) ? max(0, (int)$_POST['nomor']) : 0;
        $posisi = is_string($_POST['posisi'] ?? null) ? $_POST['posisi'] : '';
        if ($posisi !== '' && !preg_match('/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})_(\d{1,10})$/D', $posisi, $bagian)) {
            PesanGagal('Posisi data tidak valid.');
        }

        try {
            // Jumlah seluruh data cukup dihitung sekali saat modal dibuka
            $hasil = $posisi === '' ? ['jumlah' => JumlahLog($Conn, $syarat, $isi)] : [];
            if ($posisi === '') {
                $hasil['csv'] = $hasil['jumlah'] > BATAS_EXCEL_LOG;
            } else {
                // Lanjutkan setelah baris terakhir yang tampil, sehingga log baru tidak menyebabkan baris ganda
                $syarat .= ' AND l.datetime_log <= ? AND (l.datetime_log < ? OR l.id_log < ?)';
                array_push($isi, $bagian[1], $bagian[1], $bagian[2]);
            }

            // Ambil satu baris lebih banyak untuk mengetahui apakah masih ada data berikutnya
            $stmt = $Conn->prepare("SELECT l.id_log, l.datetime_log, l.kategori_log, l.deskripsi_log, a.nama_akses
                FROM log l JOIN akses a ON a.id_akses = l.id_akses
                WHERE {$syarat} ORDER BY l.datetime_log DESC, l.id_log DESC LIMIT " . (BATAS_BARIS_LOG + 1));
            $stmt->execute($isi);
            $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        } catch (Throwable $e) {
            PesanErrorServer('Tabel log aktivitas', $e);
        }

        $lanjut = count($daftar) > BATAS_BARIS_LOG;
        $daftar = array_slice($daftar, 0, BATAS_BARIS_LOG);
        $akhir  = end($daftar);
        $html   = '';
        foreach ($daftar as $data) {
            $html .= '<tr><td class="text-center">' . ++$nomor . '</td>'
                . '<td class="text-nowrap">' . Esc(UtcKeLokal($data['datetime_log'], 'd/m/Y H:i:s T')) . '</td>'
                . ($milik === null ? '<td>' . Esc($data['nama_akses']) . '</td>' : '')
                . '<td>' . Esc($data['kategori_log']) . '</td>'
                . '<td class="text-break">' . Esc($data['deskripsi_log']) . '</td></tr>';
        }
        header('Content-Type: application/json');
        echo json_encode($hasil + [
            'html'   => $html,
            'nomor'  => $nomor,
            'posisi' => $lanjut ? $akhir['datetime_log'] . '_' . $akhir['id_log'] : ''
        ]);
    }

    // Mengirim seluruh log sesuai modal yang sedang dibuka; memerlukan _FungsiExcel.php.
    // Data dalam jumlah besar dikirim sebagai CSV langsung dari database agar tidak membebani memori server.
    function KirimExportLog($Conn, $milik = null) {
        [$syarat, $isi] = SyaratLog($milik);
        $namaFile = ($milik === null ? 'Log-Aktivitas-' : 'Aktivitas-Saya-') . $_POST['waktu'];
        $zona     = WaktuLokal('T');

        // Kolom User hanya diperlukan jika datanya berisi banyak user
        $kolom = ['waktu' => ["Tanggal/Jam ({$zona})", 22, 'dd/mm/yyyy hh:mm:ss'], 'nama' => ['User', 28, ''], 'kategori' => ['Kategori', 24, ''], 'deskripsi' => ['Deskripsi', 50, '']];
        if ($milik !== null) {
            unset($kolom['nama']);
        }

        // Lepaskan sesi dan batas waktu agar halaman lain tetap dapat dibuka selama export berjalan
        session_write_close();
        set_time_limit(0);

        try {
            $jumlah = JumlahLog($Conn, $syarat, $isi);
            if ($jumlah === 0) {
                PesanGagal('Tidak ada log aktivitas pada periode ini.');
            }
            $stmt = $Conn->prepare("SELECT l.datetime_log, a.nama_akses, l.kategori_log, l.deskripsi_log
                FROM log l JOIN akses a ON a.id_akses = l.id_akses
                WHERE {$syarat} ORDER BY l.datetime_log DESC, l.id_log DESC");
            $stmt->execute($isi);

            // Baris dibaca satu per satu tanpa menampung seluruh hasil query
            $stmt->bind_result($waktuLog, $nama, $kategori, $deskripsi);
            $ambil = function () use ($stmt, &$waktuLog, &$nama, &$kategori, &$deskripsi) {
                while ($stmt->fetch()) {
                    yield ['waktu' => UtcKeLokal($waktuLog, 'Y-m-d H:i:s'), 'nama' => $nama, 'kategori' => $kategori, 'deskripsi' => $deskripsi];
                }
            };

            if ($jumlah <= BATAS_EXCEL_LOG) {
                $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
                TulisSheet($spreadsheet->getActiveSheet(), 'Log Aktivitas', $kolom, $ambil());
                $isiFile = SusunExcel($spreadsheet);
            }
        } catch (Throwable $e) {
            PesanErrorServer('Export log aktivitas', $e);
        }
        if (isset($isiFile)) {
            KirimExcel($isiFile, $namaFile . '.xlsx');
        }

        // Pemisah titik koma mengikuti Excel berbahasa Indonesia; BOM menandai teks UTF-8
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $namaFile . '.csv"');
        header('Cache-Control: max-age=0');
        $keluaran = fopen('php://output', 'w');
        fwrite($keluaran, "\xEF\xBB\xBF");
        fputcsv($keluaran, array_merge(['No'], array_column($kolom, 0)), ';', '"', '');

        // Teks yang diawali tanda rumus diberi petik agar tidak dijalankan oleh Excel
        $aman = fn($teks) => preg_match('/^[=+\-@\t\r]/', $teks) ? "'" . $teks : $teks;
        $no   = 0;
        try {
            foreach ($ambil() as $data) {
                fputcsv($keluaran, array_merge([++$no], array_map($aman, array_values(array_intersect_key($data, $kolom)))), ';', '"', '');
            }
        } catch (Throwable $e) {
            error_log('Export CSV log aktivitas: ' . $e->getMessage());
            fputcsv($keluaran, ['File tidak lengkap karena terjadi kesalahan. Silakan export ulang.'], ';', '"', '');
        }
        exit;
    }
?>
