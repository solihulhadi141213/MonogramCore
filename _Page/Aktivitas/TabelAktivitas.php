<?php
    // Mengirim 10 baris log berikutnya beserta penanda posisi untuk pengambilan selanjutnya (JSON)
    $KodeIzin = 'Log Aktivitas';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiAktivitas.php";
    [$syarat, $isi] = SyaratLog();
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
            . '<td>' . Esc($data['nama_akses']) . '</td>'
            . '<td>' . Esc($data['kategori_log']) . '</td>'
            . '<td class="text-break">' . Esc($data['deskripsi_log']) . '</td></tr>';
    }
    header('Content-Type: application/json');
    echo json_encode($hasil + [
        'html'   => $html,
        'nomor'  => $nomor,
        'posisi' => $lanjut ? $akhir['datetime_log'] . '_' . $akhir['id_log'] : ''
    ]);
?>
