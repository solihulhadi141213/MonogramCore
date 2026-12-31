<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Detail Mutasi Kas';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiMutasiKas.php";
    include "../../_Config/SettingGeneral.php";
    require "../../vendor/autoload.php";
    $DataMutasi = AmbilMutasiWajib($Conn);
    $waktu      = fn($nilai) => Esc(UtcKeLokal($nilai, 'd/m/Y H:i T'));
    $rupiah     = fn($nilai) => strip_tags(TampilJumlahKas($nilai));
    $baris      = fn($label, $nilai) => '<tr><td class="label">' . $label . '</td><td>' . $nilai . '</td></tr>';
    $Judul      = $DataMutasi['kategori_transaksi'] === 'Saldo Awal' ? 'Bukti Saldo Awal Kas' : 'Bukti Mutasi Kas';

    // Memperkecil logo dan mengganti latar transparan menjadi putih di memori, karena PNG transparan berukuran besar lambat diproses.
    // Mengembalikan teks kosong jika file tidak dapat dibaca, sehingga PDF tetap tercetak tanpa logo.
    function LogoCetak($file) {
        $asli = is_file($file) ? @imagecreatefromstring(file_get_contents($file)) : false;
        if ($asli === false) {
            return '';
        }
        $skala  = min(1, 600 / max(imagesx($asli), imagesy($asli)));
        $lebar  = max(1, (int)round(imagesx($asli) * $skala));
        $tinggi = max(1, (int)round(imagesy($asli) * $skala));
        $kecil  = imagecreatetruecolor($lebar, $tinggi);
        imagefill($kecil, 0, 0, imagecolorallocate($kecil, 255, 255, 255));
        imagecopyresampled($kecil, $asli, 0, 0, 0, 0, $lebar, $tinggi, imagesx($asli), imagesy($asli));
        ob_start();
        imagepng($kecil);
        return ob_get_clean();
    }

    // Header: logo 1:1, nama perusahaan, dan kontak yang sudah diisi
    $IsiLogo  = LogoCetak(__DIR__ . '/../../' . rawurldecode($path_logo));
    $kontak   = array_filter([$telepon_bisnis, $email_bisnis], fn($nilai) => trim((string)$nilai) !== '');
    $html = '<style>
            body { font-family: dejavusanscondensed; font-size: 10pt; }
            table { width: 100%; border-collapse: collapse; }
            h1 { font-size: 14pt; text-align: center; margin: 14pt 0 10pt 0; }
            h2 { font-size: 11pt; margin: 14pt 0 4pt 0; }
            td { padding: 3pt 0; vertical-align: top; }
            .label { width: 35%; }
            .kop td { border-bottom: 1.5pt solid #000000; padding-bottom: 8pt; vertical-align: middle; }
            .kas td, .kas th { border: 0.5pt solid #555555; padding: 4pt 6pt; text-align: left; }
            .kas .angka { text-align: right; }
        </style>
        <table class="kop"><tr>
            <td style="width: 35%;">' . ($IsiLogo === '' ? '' : '<img src="var:logo" style="width: 22mm;">') . '</td>
            <td style="text-align: right;"><b style="font-size: 13pt;">' . Esc($title_page) . '</b><br>' . nl2br(Esc($alamat_bisnis)) . '<br>' . Esc(implode(' | ', $kontak)) . '</td>
        </tr></table>
        <h1>' . $Judul . '</h1>';

    // Informasi transaksi
    $html .= '<table>' . $baris('Kode', Esc($DataMutasi['kode_transaksi'])) . $baris('Tanggal', $waktu($DataMutasi['datetime_transaksi']));
    if ($DataMutasi['kategori_transaksi'] !== 'Saldo Awal') {
        $html .= $baris('Kas Asal', Esc($DataMutasi['nama_kas_asal']));
    }
    $html .= $baris('Kas Tujuan', Esc($DataMutasi['nama_kas_tujuan'])) . $baris('Nominal', $rupiah($DataMutasi['jumlah']));
    if ($DataMutasi['kategori_transaksi'] !== 'Saldo Awal') {
        $html .= $baris('Biaya Transfer', $rupiah($DataMutasi['biaya'])) . $baris('Metode Pembayaran', Esc($DataMutasi['metode']));
    }
    $html .= $baris('Status', Esc($DataMutasi['status'])) . '</table>';

    // Catatan uang keluar dan masuk
    $html .= '<h2>Transaksi Kas</h2><table class="kas"><tr><th>Kas</th><th>Arah</th><th>Keterangan</th><th class="angka">Nominal</th></tr>';
    foreach (AmbilCatatanKas($Conn, $DataMutasi['id_transaksi']) as $catatan) {
        $html .= '<tr><td>' . Esc($catatan['nama_kas']) . '</td><td>' . Esc($catatan['arah_kas']) . '</td><td>' . Esc($catatan['keterangan'] ?? '-') . '</td><td class="angka">' . $rupiah($catatan['nominal']) . '</td></tr>';
    }
    $html .= '</table><h2>Pencatatan</h2><table>' . $baris('Dibuat Oleh', Esc($DataMutasi['CreateByName']) . ', ' . $waktu($DataMutasi['CreateAt']));
    if (!empty($DataMutasi['UpdateByName'])) {
        $html .= $baris('Diubah Oleh', Esc($DataMutasi['UpdateByName']) . ', ' . $waktu($DataMutasi['UpdateAt']));
    }
    $html .= '</table>';

    try {
        $mpdf = new \Mpdf\Mpdf(['format' => 'A4', 'margin_left' => 15, 'margin_right' => 15, 'margin_top' => 12, 'margin_bottom' => 15]);
        $mpdf->SetTitle($Judul . ' ' . $DataMutasi['kode_transaksi']);
        $mpdf->SetHTMLFooter('<div style="text-align: right; font-size: 8pt;">Dicetak ' . Esc(WaktuLokal('d/m/Y H:i T')) . '</div>');
        $mpdf->imageVars['logo'] = $IsiLogo;
        $mpdf->WriteHTML($html);
        $pdf = $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
    } catch (Throwable $e) {
        PesanErrorServer('Cetak mutasi kas', $e);
    }

    // Catat log lalu tampilkan PDF pada tab baru
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Mutasi Kas', 'Cetak Mutasi Kas');
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9-]/', '', $DataMutasi['kode_transaksi']) . '.pdf"');
    header('X-Content-Type-Options: nosniff');
    echo $pdf;
?>
