<?php
    // Validasi izin lalu tampilkan ringkasan sesi yang akan dihapus
    $KodeIzin = 'Hapus Stok Opname';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    $DataSesi = AmbilSesiWajib($Conn);
    echo '<input type="hidden" name="id_stok_opename" value="' . (int)$DataSesi['id_stok_opename'] . '">';
    include "_RingkasanSesiOpname.php";
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    <?php if ($DataSesi['jumlah_item'] > 0) { ?>
        Riwayat <b><?php echo FormatAngka($DataSesi['jumlah_item']); ?> barang</b> pada sesi ini akan ikut terhapus.<br>
    <?php } ?>
    Stok barang tidak berubah saat sesi dihapus.<br>
    Data yang dihapus tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus sesi stok opname tersebut?
</div>
