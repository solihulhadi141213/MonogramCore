<?php
    // Validasi izin lalu tampilkan ringkasan biaya operasional yang akan dihapus
    $KodeIzin = 'Hapus Biaya Operasional';
    include "../Akses/_ValidasiRequest.php";
    include "../Riwayat/_PeringatanHapus.php";
    $DataBiayaOperasional = AmbilDataWajib($Conn, 'biaya_operasional', 'id_biaya_operasional', 'Biaya operasional');
    echo '<input type="hidden" name="id_biaya_operasional" value="' . (int)$DataBiayaOperasional['id_biaya_operasional'] . '">';
    include "_RingkasanBiayaOperasional.php";
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    <?php echo PeringatanRiwayat($Conn, 'transaksi', 'id_biaya_operasional', (int)$DataBiayaOperasional['id_biaya_operasional'], 'biaya operasional'); ?>
    Data yang dihapus tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus biaya operasional tersebut?
</div>
