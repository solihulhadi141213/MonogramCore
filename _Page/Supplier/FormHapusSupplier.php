<?php
    // Validasi izin lalu tampilkan ringkasan supplier yang akan dihapus
    $KodeIzin = 'Hapus Supplier';
    include "../Akses/_ValidasiRequest.php";
    include "../Riwayat/_PeringatanHapus.php";
    $DataSupplier = AmbilDataWajib($Conn, 'supplier', 'id_supplier', 'Data supplier');
    echo '<input type="hidden" name="id_supplier" value="' . (int)$DataSupplier['id_supplier'] . '">';
    include "_RingkasanSupplier.php";
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    <?php echo PeringatanRiwayat($Conn, 'transaksi', 'id_supplier', (int)$DataSupplier['id_supplier'], 'supplier'); ?>
    Data yang dihapus tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus supplier tersebut?
</div>
