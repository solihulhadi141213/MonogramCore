<?php
    // Berkas pendukung: kode transaksi, metode pembayaran, dan cetak PDF untuk semua jenis transaksi.
    // Dimuat setelah ../Akses/_ValidasiRequest.php karena memakai Esc() dan SudahDipakai().
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Membuat kode transaksi yang belum dipakai, contoh: MUT-20270101-A7K2M; karakter yang mirip tidak dipakai
    function BuatKodeTransaksi($Conn, $awalan) {
        $karakter = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
        do {
            $kode = $awalan . '-' . WaktuLokal('Ymd') . '-';
            for ($i = 0; $i < 5; $i++) {
                $kode .= $karakter[random_int(0, strlen($karakter) - 1)];
            }
        } while (SudahDipakai($Conn, 'transaksi', 'kode_transaksi', $kode, 'id_transaksi'));
        return $kode;
    }

    // Mengambil pilihan metode dari kolom enum agar selalu sesuai dengan database
    function DaftarMetode($Conn) {
        $kolom = $Conn->query("SHOW COLUMNS FROM transaksi_pembayaran LIKE 'metode'")->fetch_assoc();
        preg_match_all("/'([^']+)'/", $kolom['Type'], $hasil);
        return $hasil[1];
    }

    // Menampilkan metode pembayaran sebagai badge
    function LabelMetode($metode) {
        $warna = ['Manual' => 'bg-secondary', 'Transfer' => 'bg-primary', 'Online' => 'bg-info text-dark', 'QRIS' => 'bg-success'];
        return empty($metode) ? '-' : '<span class="badge ' . ($warna[$metode] ?? 'bg-secondary') . '">' . Esc($metode) . '</span>';
    }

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

    // Menyusun PDF satu transaksi dengan kop perusahaan; pemanggil sudah memuat vendor/autoload.php.
    // $isi adalah HTML di bawah judul; class yang tersedia: label, kas (tabel bergaris), dan angka (rata kanan).
    function SusunPdfTransaksi($Conn, $judul, $kode, $isi) {
        include __DIR__ . '/../../_Config/SettingGeneral.php';
        $logo   = LogoCetak(__DIR__ . '/../../' . rawurldecode($path_logo));
        $kontak = array_filter([$telepon_bisnis, $email_bisnis], fn($nilai) => trim((string)$nilai) !== '');
        $html   = '<style>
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
                <td style="width: 35%;">' . ($logo === '' ? '' : '<img src="var:logo" style="width: 22mm;">') . '</td>
                <td style="text-align: right;"><b style="font-size: 13pt;">' . Esc($title_page) . '</b><br>' . nl2br(Esc($alamat_bisnis)) . '<br>' . Esc(implode(' | ', $kontak)) . '</td>
            </tr></table>
            <h1>' . Esc($judul) . '</h1>' . $isi;
        $mpdf = new \Mpdf\Mpdf(['format' => 'A4', 'margin_left' => 15, 'margin_right' => 15, 'margin_top' => 12, 'margin_bottom' => 15]);
        $mpdf->SetTitle($judul . ' ' . $kode);
        $mpdf->SetHTMLFooter('<div style="text-align: right; font-size: 8pt;">Dicetak ' . Esc(WaktuLokal('d/m/Y H:i T')) . '</div>');
        $mpdf->imageVars['logo'] = $logo;
        $mpdf->WriteHTML($html);
        return $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
    }

    // Mengirim PDF ke tab baru dengan nama file sesuai kode transaksi
    function KirimPdf($pdf, $kode) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9-]/', '', $kode) . '.pdf"');
        header('X-Content-Type-Options: nosniff');
        echo $pdf;
        exit;
    }
?>
