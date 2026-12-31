<?php
    // Validasi izin lalu tampilkan ringkasan kategori harga yang akan dihapus
    $KodeIzin = 'Hapus Kategori Harga';
    include "../Akses/_ValidasiRequest.php";
    $DataKategoriHarga = AmbilDataWajib($Conn, 'barang_kategori_harga', 'id_barang_kategori_harga', 'Kategori harga');
    echo '<input type="hidden" name="id_barang_kategori_harga" value="' . (int)$DataKategoriHarga['id_barang_kategori_harga'] . '">';
    include "_RingkasanKategoriHarga.php";
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    <?php if ($JumlahBarang > 0) { ?>
        Harga jual <b><?php echo number_format($JumlahBarang, 0, ',', '.'); ?> barang</b> pada kategori ini akan ikut terhapus.<br>
    <?php } ?>
    Data yang dihapus tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus kategori harga tersebut?
</div>