<?php
    // Validasi izin lalu tampilkan detail kategori harga
    $KodeIzin = 'Detail Kategori Harga';
    include "../Akses/_ValidasiRequest.php";
    $DataKategoriHarga = AmbilDataWajib($Conn, 'barang_kategori_harga', 'id_barang_kategori_harga', 'Kategori harga');
    include "_RingkasanKategoriHarga.php";
?>
