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

    // Menyusun syarat pencarian dari waktu, user, dan kategori; hasilnya dipakai bersama oleh tabel dan export
    function SyaratLog() {
        $syarat = ['l.datetime_log >= ?', 'l.datetime_log < ?'];
        $isi    = RentangUtc(AmbilWaktuLog());
        if (($_POST['id_akses'] ?? '') !== '') {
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
?>
