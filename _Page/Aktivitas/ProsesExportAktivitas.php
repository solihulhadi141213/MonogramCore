<?php
    // Validasi izin dan token, lalu export seluruh log sesuai modal yang sedang dibuka.
    // Data dalam jumlah besar dikirim sebagai CSV langsung dari database agar tidak membebani memori server.
    $KodeIzin  = 'Log Aktivitas';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiAktivitas.php";
    include "../Barang/_FungsiExcel.php";
    [$syarat, $isi] = SyaratLog();
    $namaFile = 'Log-Aktivitas-' . $_POST['waktu'];
    $zona     = WaktuLokal('T');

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
            TulisSheet($spreadsheet->getActiveSheet(), 'Log Aktivitas', [
                'waktu'     => ["Tanggal/Jam ({$zona})", 22, 'dd/mm/yyyy hh:mm:ss'],
                'nama'      => ['User', 28, ''],
                'kategori'  => ['Kategori', 24, ''],
                'deskripsi' => ['Deskripsi', 50, '']
            ], $ambil());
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
    fputcsv($keluaran, ['No', "Tanggal/Jam ({$zona})", 'User', 'Kategori', 'Deskripsi'], ';', '"', '');

    // Teks yang diawali tanda rumus diberi petik agar tidak dijalankan oleh Excel
    $aman = fn($teks) => preg_match('/^[=+\-@\t\r]/', $teks) ? "'" . $teks : $teks;
    $no   = 0;
    try {
        foreach ($ambil() as $data) {
            fputcsv($keluaran, [++$no, $data['waktu'], $aman($data['nama']), $aman($data['kategori']), $aman($data['deskripsi'])], ';', '"', '');
        }
    } catch (Throwable $e) {
        error_log('Export CSV log aktivitas: ' . $e->getMessage());
        fputcsv($keluaran, ['File tidak lengkap karena terjadi kesalahan. Silakan export ulang.'], ';', '"', '');
    }
    exit;
?>
