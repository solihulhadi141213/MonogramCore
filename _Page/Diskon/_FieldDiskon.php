<?php
    // Berkas pendukung: field form diskon untuk modal tambah dan edit.
    // Pemanggil mengisi $DataDiskon dan $DataBarang saat edit; tanpa keduanya field tampil kosong.
    if (!defined('SASARAN_DISKON')) {
        http_response_code(404);
        exit;
    }
    $Prefix = empty($DataDiskon) ? 'Tambah' : 'Edit';
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>BarangDiskon">Barang</label>
        <select class="form-control select2-form" name="id_barang" id="<?php echo $Prefix; ?>BarangDiskon" data-url="_Page/Barang/PilihanBarang.php" data-placeholder="Pilih barang" required>
            <option value=""></option>
            <?php if (!empty($DataBarang)) { ?>
                <option value="<?php echo (int)$DataBarang['id_barang']; ?>" selected><?php echo Esc($DataBarang['kode_barang'] . ' - ' . $DataBarang['nama_barang']); ?></option>
            <?php } ?>
        </select>
    </div>
</div>
<?php include "_FieldPeriodeDiskon.php"; ?>
<div class="row mb-3">
    <div class="col-md-12 pratinjau-diskon">
        <?php
            if (!empty($DataDiskon)) {
                TampilHargaDiskon($Conn, (int)$DataDiskon['id_barang'], (int)$DataDiskon['diskon']);
            }
        ?>
    </div>
</div>
