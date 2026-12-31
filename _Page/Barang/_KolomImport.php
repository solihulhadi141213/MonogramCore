<?php
    // Berkas pendukung: susunan kolom import barang, dipakai bersama oleh template dan proses import.
    if (!function_exists('BacaRupiah')) {
        http_response_code(404);
        exit;
    }

    // Kolom tetap berisi [judul, contoh isi]; kolom harga jual ditambahkan setelahnya sesuai kategori harga
    const KOLOM_IMPORT_BARANG = [
        'kode_barang'      => ['Kode Barang', ['DRS-001', 'KMJ-001', 'AKS-001']],
        'nama_barang'      => ['Nama Barang', ['Dress Batik', 'Kemeja Linen', 'Bros Bunga']],
        'kategori_barang'  => ['Kategori', ['Dress', 'Kemeja', 'Aksesori']],
        'deskripsi_barang' => ['Deskripsi', ['Dress batik lengan panjang', '', 'Bros bahan kuningan']],
        'satuan_barang'    => ['Satuan', ['PCS', 'PCS', 'PCS']],
        'stok_barang'      => ['Stok', [12, 20, 35]],
        'stok_minimum'     => ['Stok Minimum', [3, 5, 10]],
        'harga_beli'       => ['Harga Pokok', [150000, 90000, 15000]]
    ];
    const AWALAN_KOLOM_HARGA = 'Harga Jual ';
?>
