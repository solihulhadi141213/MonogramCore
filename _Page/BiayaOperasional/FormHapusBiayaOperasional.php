<?php
    // Validasi izin lalu tampilkan ringkasan biaya operasional yang akan dihapus
    $KodeIzin = 'Hapus Biaya Operasional';
    include "../Akses/_ValidasiRequest.php";
    $DataBiayaOperasional = AmbilDataWajib($Conn, 'biaya_operasional', 'id_biaya_operasional', 'Biaya operasional');
    echo '<input type="hidden" name="id_biaya_operasional" value="' . (int)$DataBiayaOperasional['id_biaya_operasional'] . '">';
    include "_RingkasanBiayaOperasional.php";
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    <?php if ($RingkasanTransaksi['jumlah'] > 0) { ?>
        <b><?php echo number_format($RingkasanTransaksi['jumlah'], 0, ',', '.'); ?> transaksi</b> yang memakai biaya ini tetap tersimpan beserta nama biayanya.<br>
    <?php } ?>
    Data yang dihapus tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus biaya operasional tersebut?
</div>
