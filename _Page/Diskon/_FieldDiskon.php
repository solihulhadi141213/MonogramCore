<?php
    // Berkas pendukung: field form diskon untuk modal tambah dan edit.
    // Pemanggil mengisi $DataDiskon dan $DataBarang saat edit; tanpa keduanya field tampil kosong.
    if (!defined('SASARAN_DISKON')) {
        http_response_code(404);
        exit;
    }
    $Prefix = empty($DataDiskon) ? 'Tambah' : 'Edit';
    $WaktuForm = fn($kolom) => empty($DataDiskon) ? '' : UtcKeLokal($DataDiskon[$kolom], 'Y-m-d\TH:i');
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
<div class="row">
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>PersenDiskon">Diskon</label>
        <div class="input-group">
            <input type="number" class="form-control" name="diskon" id="<?php echo $Prefix; ?>PersenDiskon" min="1" max="100" step="1" value="<?php echo empty($DataDiskon) ? '' : (int)$DataDiskon['diskon']; ?>" required>
            <span class="input-group-text">%</span>
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>SasaranDiskon">Berlaku Untuk</label>
        <select class="form-control" name="hanya_untuk_member" id="<?php echo $Prefix; ?>SasaranDiskon" required>
            <?php foreach (SASARAN_DISKON as $nilai => $label) { ?>
                <option value="<?php echo $nilai; ?>"<?php echo (int)($DataDiskon['hanya_untuk_member'] ?? 0) === $nilai ? ' selected' : ''; ?>><?php echo $label; ?></option>
            <?php } ?>
        </select>
    </div>
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>MulaiDiskon">Mulai</label>
        <input type="datetime-local" class="form-control" name="datetime_start" id="<?php echo $Prefix; ?>MulaiDiskon" value="<?php echo $WaktuForm('datetime_start'); ?>" required>
    </div>
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>BerakhirDiskon">Berakhir</label>
        <input type="datetime-local" class="form-control" name="datetime_end" id="<?php echo $Prefix; ?>BerakhirDiskon" value="<?php echo $WaktuForm('datetime_end'); ?>" required>
    </div>
    <div class="col-md-12 mb-3">
        <small>Waktu mengikuti zona waktu anda (<?php echo Esc(WaktuLokal('T')); ?>). Periode tidak boleh bertumpuk dengan diskon lain untuk barang dan sasaran yang sama</small>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12 pratinjau-diskon">
        <?php
            if (!empty($DataDiskon)) {
                TampilHargaDiskon($Conn, (int)$DataDiskon['id_barang'], (int)$DataDiskon['diskon']);
            }
        ?>
    </div>
</div>
