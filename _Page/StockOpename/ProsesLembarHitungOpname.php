<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Export Stok Opname';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    require "../../vendor/autoload.php";
    $DataSesi = AmbilSesiWajib($Conn);
    WajibSesiBerjalan($DataSesi);
    $syarat = ($_POST['kondisi'] ?? '') === 'semua' ? '' : 'WHERE t.id_stok_opename_barang IS NULL';

    try {
        $daftar = $Conn->query("SELECT t.kode_barang, t.nama_barang, t.satuan_barang FROM " . SumberRincian($DataSesi['id_stok_opename']) . " t {$syarat} ORDER BY t.nama_barang ASC, t.id_barang ASC")->fetch_all(MYSQLI_ASSOC);
        if (empty($daftar)) {
            PesanGagal('Tidak ada barang yang dapat dicetak pada lembar hitung.');
        }

        // Baris digambar langsung, bukan dari tabel HTML, agar ribuan barang tidak menghabiskan memori
        $mpdf = new \Mpdf\Mpdf(['format' => 'A4', 'margin_left' => 10, 'margin_right' => 10, 'margin_top' => 10, 'margin_bottom' => 15, 'margin_header' => 0, 'margin_footer' => 6]);
        $mpdf->SetTitle('Lembar Hitung Stok Opname');
        $mpdf->SetHTMLFooter('<div style="text-align: right; font-family: sans-serif; font-size: 8pt;">Halaman {PAGENO} dari {nbpg}</div>');
        $mpdf->SetAutoPageBreak(false);
        $mpdf->AddPage();
        $mpdf->SetFont('dejavusanscondensed', 'B', 13);
        $mpdf->Cell(190, 8, 'Lembar Hitung Stok Opname', 0, 1, 'C');
        $mpdf->SetFont('dejavusanscondensed', '', 9);
        $mpdf->Cell(95, 9, 'Tanggal: ' . TampilTanggal($DataSesi['tanggal']), 0, 0);
        $mpdf->Cell(95, 9, 'Petugas: ........................................', 0, 1, 'R');

        // Teks yang melebihi lebar kolom dipotong
        $potong = function ($teks, $lebar) use ($mpdf) {
            $teks = trim(preg_replace('/\s+/u', ' ', (string)$teks));
            if ($mpdf->GetStringWidth($teks) <= $lebar) {
                return $teks;
            }
            for ($bawah = 0, $atas = mb_strlen($teks, 'UTF-8'); $bawah < $atas;) {
                $tengah = intdiv($bawah + $atas + 1, 2);
                if ($mpdf->GetStringWidth(mb_substr($teks, 0, $tengah, 'UTF-8') . '...') <= $lebar) {
                    $bawah = $tengah;
                } else {
                    $atas = $tengah - 1;
                }
            }
            return mb_substr($teks, 0, $bawah, 'UTF-8') . '...';
        };
        $kolom = ['No' => 12, 'Kode' => 36, 'Barang' => 62, 'Satuan' => 18, 'Stock Akhir' => 22, 'Keterangan' => 40];
        $judul = function () use ($mpdf, $kolom) {
            $mpdf->SetFont('dejavusanscondensed', 'B', 9);
            foreach ($kolom as $nama => $lebar) {
                $mpdf->Cell($lebar, 8, $nama, 1, 0, 'L');
            }
            $mpdf->Ln();
            $mpdf->SetFont('dejavusanscondensed', '', 9);
        };
        $judul();
        foreach ($daftar as $i => $barang) {
            // Judul kolom diulang di setiap halaman; batas bawah A4 menyisakan tempat nomor halaman
            if ($mpdf->y + 8 > 282) {
                $mpdf->AddPage();
                $judul();
            }
            $isi = [$i + 1, $barang['kode_barang'], $barang['nama_barang'], $barang['satuan_barang'], '', ''];
            foreach (array_values($kolom) as $nomor => $lebar) {
                $mpdf->Cell($lebar, 8, $potong($isi[$nomor], $lebar - 3), 1, 0, 'L');
            }
            $mpdf->Ln();
        }
        $pdf = $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
    } catch (Throwable $e) {
        PesanErrorServer('Lembar hitung stok opname', $e);
    }

    // Tampilkan PDF pada tab baru lalu catat log
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Stok Opname', 'Cetak Lembar Hitung Stok Opname');
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="Lembar-Hitung-' . $DataSesi['tanggal'] . '.pdf"');
    header('X-Content-Type-Options: nosniff');
    echo $pdf;
?>
