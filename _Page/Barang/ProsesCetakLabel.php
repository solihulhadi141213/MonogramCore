<?php
    use Picqer\Barcode\BarcodeGeneratorPNG;

    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Cetak Label Barang';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiBarang.php";
    include "_UkuranLabel.php";
    require "../../vendor/autoload.php";

    $ukuran = is_string($_POST['ukuran'] ?? null) ? $_POST['ukuran'] : '';
    if (!isset(UKURAN_LABEL[$ukuran])) {
        PesanGagal('Ukuran label belum dipilih.');
    }
    [, $lebar, $tinggi, $kolom] = UKURAN_LABEL[$ukuran];
    $id_kategori = is_scalar($_POST['id_barang_kategori_harga'] ?? null) ? (int)$_POST['id_barang_kategori_harga'] : 0;
    $InputBarang = is_array($_POST['barang'] ?? null) ? $_POST['barang'] : [];
    $InputJumlah = is_array($_POST['jumlah'] ?? null) ? $_POST['jumlah'] : [];
    if (empty($InputBarang) || count($InputBarang) > MAKSIMAL_BARIS_LABEL) {
        PesanGagal('Pilih 1 sampai ' . MAKSIMAL_BARIS_LABEL . ' barang yang akan dicetak labelnya.');
    }

    try {
        // Susun isi label sebanyak jumlah yang diminta; ukuran barcode mengikuti lebar label
        $generator = new BarcodeGeneratorPNG();
        $daftar    = [];
        foreach ($InputBarang as $nomor => $id_barang) {
            $barang = is_string($id_barang) ? AmbilBaris($Conn, 'barang', 'id_barang', $id_barang) : null;
            if (empty($barang)) {
                PesanGagal('Barang pada salah satu baris belum dipilih atau tidak ditemukan.');
            }
            $jumlah = filter_var($InputJumlah[$nomor] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => MAKSIMAL_LABEL]]);
            if ($jumlah === false || count($daftar) + $jumlah > MAKSIMAL_LABEL) {
                PesanGagal('Jumlah label harus berupa angka dengan total maksimal ' . MAKSIMAL_LABEL . ' label.');
            }
            $harga = '';
            foreach ($id_kategori > 0 ? HargaPerKategori($Conn, (int)$barang['id_barang']) : [] as $kategori) {
                if ((int)$kategori['id_barang_kategori_harga'] === $id_kategori && $kategori['harga'] !== null) {
                    $harga = '<div class="harga">' . TampilRupiah($kategori['harga']) . '</div>';
                }
            }
            // Hentikan proses agar label tidak tercetak tanpa harga saat harga diminta
            if ($id_kategori > 0 && $harga === '') {
                PesanGagal('Barang ' . $barang['nama_barang'] . ' belum memiliki harga jual pada kategori yang dipilih.');
            }
            $barcode = base64_encode($generator->getBarcode($barang['kode_barang'], $generator::TYPE_CODE_128, 4, 120));
            $label   = '<div class="nama">' . Esc(mb_strimwidth($barang['nama_barang'], 0, 28, '...', 'UTF-8')) . '</div>'
                . '<img src="data:image/png;base64,' . $barcode . '" style="width: ' . ($lebar - 8) . 'mm; height: 11mm;">'
                . '<div class="kode">' . Esc($barang['kode_barang']) . '</div>' . $harga;
            $daftar  = array_merge($daftar, array_fill(0, $jumlah, $label));
        }

        // Kertas label dicetak satu label per halaman, sedangkan A4 disusun dalam tabel
        $a4   = $kolom > 1;
        $mpdf = new \Mpdf\Mpdf([
            'format'        => $a4 ? 'A4' : [$lebar, $tinggi],
            'margin_left'   => $a4 ? 10 : 2,
            'margin_right'  => $a4 ? 10 : 2,
            'margin_top'    => $a4 ? 10 : 2,
            'margin_bottom' => $a4 ? 10 : 1,
            'margin_header' => 0,
            'margin_footer' => 0
        ]);
        $mpdf->SetTitle('Label Barang');
        $mpdf->WriteHTML('body { font-family: sans-serif; text-align: center; } .nama { font-size: 8pt; font-weight: bold; } .kode { font-size: 7pt; } .harga { font-size: 9pt; font-weight: bold; } table { border-collapse: collapse; } td { width: ' . $lebar . 'mm; height: ' . $tinggi . 'mm; border: 0.1mm dashed #999999; text-align: center; vertical-align: middle; }', \Mpdf\HTMLParserMode::HEADER_CSS);
        if ($a4) {
            $html = '';
            foreach (array_chunk($daftar, $kolom) as $baris) {
                $html .= '<tr><td>' . implode('</td><td>', array_pad($baris, $kolom, '')) . '</td></tr>';
            }
            $mpdf->WriteHTML('<table>' . $html . '</table>');
        } else {
            foreach ($daftar as $i => $label) {
                if ($i > 0) {
                    $mpdf->AddPage();
                }
                $mpdf->WriteHTML('<div>' . $label . '</div>', \Mpdf\HTMLParserMode::HTML_BODY);
            }
        }
        $pdf = $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
    } catch (Throwable $e) {
        PesanErrorServer('Cetak label barang', $e);
    }

    // Tampilkan PDF pada tab baru lalu catat log
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Barang', 'Cetak Label Barang');
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="Label-Barang.pdf"');
    header('X-Content-Type-Options: nosniff');
    echo $pdf;
?>
