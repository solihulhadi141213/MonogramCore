<?php
    // Berkas pendukung: field persen, sasaran, dan periode diskon untuk form satuan dan massal.
    // Pemanggil mengisi $Prefix sebagai awalan id; $DataDiskon diisi saat edit.
    if (!defined('SASARAN_DISKON')) {
        http_response_code(404);
        exit;
    }
    $WaktuForm = fn($kolom) => empty($DataDiskon) ? '' : UtcKeLokal($DataDiskon[$kolom], 'Y-m-d\TH:i');
?>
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
