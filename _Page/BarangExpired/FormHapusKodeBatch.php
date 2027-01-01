<?php
    // Validasi izin lalu tampilkan ringkasan kode batch yang akan dihapus
    $KodeIzin = 'Hapus Kode Batch';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiKodeBatch.php";
    include "../Riwayat/_PeringatanHapus.php";
    $DataBatch  = AmbilDataWajib($Conn, 'barang_bacth', 'id_barang_bacth', 'Kode batch');
    $DataBarang = AmbilBaris($Conn, 'barang', 'id_barang', (string)$DataBatch['id_barang']);
    echo '<input type="hidden" name="id_barang_bacth" value="' . (int)$DataBatch['id_barang_bacth'] . '">';
    include "_RingkasanKodeBatch.php";
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    <?php echo PeringatanRiwayat($Conn, 'transaksi_rincian', 'id_barang_bacth', (int)$DataBatch['id_barang_bacth'], 'kode batch'); ?>
    Stok barang tidak berubah saat kode batch dihapus.<br>
    Data yang dihapus tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus kode batch tersebut?
</div>
