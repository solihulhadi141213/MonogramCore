<?php
    // Tampilkan form rincian: pilihan barang untuk rincian baru, atau isian lengkap untuk rincian yang diedit
    $KodeIzin = empty($_POST['id_transaksi']) ? 'Tambah Penjualan' : 'Edit Penjualan';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjang.php";
    $id = is_string($_POST['id_transaksi_bulk'] ?? null) ? (int)$_POST['id_transaksi_bulk'] : 0;
    $BarisLama = null;
    if ($id > 0) {
        $Konteks   = AmbilKonteksPenjualan($Conn);
        $BarisLama = AmbilBarisKeranjang($Conn, $SessionIdAkses, IdDraft($Konteks), $id);
        if ($BarisLama === null) {
            PesanGagal('Rincian tidak ditemukan. Mungkin sudah dihapus atau transaksinya sudah disimpan.');
        }
        $DataBarang = AmbilBaris($Conn, 'barang', 'id_barang', (string)$BarisLama['id_barang']);
    }
?>
<input type="hidden" name="id_transaksi_bulk" value="<?php echo $id; ?>">
<div class="mb-3">
    <label for="BarangRincian">Barang</label>
    <select class="form-control select2-form" name="id_barang" id="BarangRincian" data-url="_Page/Barang/PilihanBarang.php" data-placeholder="Cari kode atau nama barang" required>
        <option value=""></option>
        <?php if ($BarisLama !== null) { ?>
            <option value="<?php echo (int)$DataBarang['id_barang']; ?>" selected><?php echo Esc($DataBarang['kode_barang'] . ' - ' . $DataBarang['nama_barang']); ?></option>
        <?php } ?>
    </select>
</div>
<div id="IsianRincianPenjualan">
    <?php
        if ($BarisLama !== null) {
            include "_IsianRincianPenjualan.php";
        }
    ?>
</div>
