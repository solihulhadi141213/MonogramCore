<?php
    // Berkas pendukung: identitas barang untuk modal detail dan konfirmasi hapus.
    if (empty($DataBarang) || !function_exists('FormatAngka')) {
        http_response_code(404);
        exit;
    }
    BarisDetail('Kode Barang', Esc($DataBarang['kode_barang']));
    BarisDetail('Nama Barang', Esc($DataBarang['nama_barang']));
    BarisDetail('Kategori', Esc($DataBarang['kategori_barang']));
    BarisDetail('Stok', FormatAngka($DataBarang['stok_barang']) . ' ' . Esc($DataBarang['satuan_barang']) . LabelStok($DataBarang));
?>
