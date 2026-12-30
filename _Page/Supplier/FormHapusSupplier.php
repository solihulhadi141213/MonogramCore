<?php
    // Validasi izin lalu tampilkan ringkasan supplier yang akan dihapus
    $KodeIzin = 'Hapus Supplier';
    include "../Akses/_ValidasiRequest.php";
    $DataSupplier = AmbilDataWajib($Conn, 'supplier', 'id_supplier', 'Data supplier');
    echo '<input type="hidden" name="id_supplier" value="' . (int)$DataSupplier['id_supplier'] . '">';
    include "_RingkasanSupplier.php";

    // Hitung transaksi yang akan kehilangan keterangan supplier
    $JumlahTransaksi = (int)$Conn->query("SELECT COUNT(*) AS jumlah FROM transaksi_jual_beli WHERE id_supplier = " . (int)$DataSupplier['id_supplier'])->fetch_assoc()['jumlah'];
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    <?php if ($JumlahTransaksi > 0) { ?>
        <?php echo $JumlahTransaksi; ?> transaksi dari supplier ini tetap tersimpan, tetapi keterangan suppliernya akan kosong.<br>
    <?php } ?>
    Data yang dihapus tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus supplier tersebut?
</div>
