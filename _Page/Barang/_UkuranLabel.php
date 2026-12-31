<?php
    // Berkas pendukung: pilihan ukuran label dan batas jumlah cetak.
    if (!function_exists('BacaRupiah')) {
        http_response_code(404);
        exit;
    }

    // Setiap ukuran berisi [nama, lebar label mm, tinggi label mm, jumlah kolom per halaman]
    const UKURAN_LABEL = [
        '50x30' => ['Label 50 x 30 mm', 50, 30, 1],
        '40x30' => ['Label 40 x 30 mm', 40, 30, 1],
        'A4'    => ['Kertas A4, 3 kolom', 63, 37, 3]
    ];
    const MAKSIMAL_BARIS_LABEL = 20;
    const MAKSIMAL_LABEL       = 500;
?>
