<?php
    // Berkas pendukung: tanggal tempo dan peringatan pada form pembayaran.
    // Pemanggil mengisi $Prefix dan $TempoTampil (false = ditampilkan TransaksiOperasional.js saat dibutuhkan).
    if (!defined('SUMBER_OPERASIONAL')) {
        http_response_code(404);
        exit;
    }
?>
<div class="row bagian-tempo<?php echo $TempoTampil ? '' : ' d-none'; ?>">
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>Tempo">Tanggal Tempo</label>
        <input type="date" class="form-control tanggal-tempo" name="tanggal_tempo" id="<?php echo $Prefix; ?>Tempo" required<?php echo $TempoTampil ? '' : ' disabled'; ?>>
    </div>
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>Peringatan">Tanggal Peringatan</label>
        <input type="date" class="form-control tanggal-peringatan" name="tanggal_peringatan" id="<?php echo $Prefix; ?>Peringatan" required<?php echo $TempoTampil ? '' : ' disabled'; ?>>
    </div>
</div>