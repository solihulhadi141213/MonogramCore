<?php
    // Validasi izin lalu tampilkan form berisi data kategori harga saat ini
    $KodeIzin = 'Edit Kategori Harga';
    include "../Akses/_ValidasiRequest.php";
    $DataKategoriHarga = AmbilDataWajib($Conn, 'barang_kategori_harga', 'id_barang_kategori_harga', 'Kategori harga');
    echo '<input type="hidden" name="id_barang_kategori_harga" value="' . (int)$DataKategoriHarga['id_barang_kategori_harga'] . '">';
    include "_FieldKategoriHarga.php";
?>
