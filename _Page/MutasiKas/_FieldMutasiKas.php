<?php
    // Berkas pendukung: field form mutasi kas.
    // Bagian dengan class bagian-saldo-awal dan bagian-mutasi ditampilkan bergantian oleh MutasiKas.js sesuai checkbox Saldo Awal.
    if (!defined('SUMBER_MUTASI')) {
        http_response_code(404);
        exit;
    }
    $Prefix   = 'Tambah';
    $Sekarang = WaktuLokal('Y-m-d\TH:i');
?>
<?php if (!empty($IjinSaldoAwal)) { ?>
<div class="row mb-3">
    <div class="col-md-12">
        <div class="form-check">
            <input type="checkbox" class="form-check-input pilih-saldo-awal" name="saldo_awal" id="<?php echo $Prefix; ?>SaldoAwal" value="1">
            <label class="form-check-label" for="<?php echo $Prefix; ?>SaldoAwal">Saldo Awal</label>
        </div>
        <small>Centang untuk mengisi saldo pertama pada kas yang belum memiliki catatan transaksi</small>
    </div>
</div>
<?php } ?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>WaktuMutasi">Tanggal dan Jam</label>
        <input type="datetime-local" class="form-control" name="datetime_transaksi" id="<?php echo $Prefix; ?>WaktuMutasi" value="<?php echo $Sekarang; ?>" required>
        <small>Mengikuti zona waktu anda (<?php echo Esc(WaktuLokal('T')); ?>)</small>
    </div>
</div>
<div class="row mb-3 bagian-mutasi">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>KasAsal">Kas Asal</label>
        <select class="form-control select2-form pilih-kas" name="id_kas_asal" id="<?php echo $Prefix; ?>KasAsal" data-placeholder="Pilih kas asal" required>
            <?php echo OpsiKas($Conn); ?>
        </select>
        <div class="detail-kas"></div>
    </div>
</div>
<div class="row mb-3 bagian-mutasi">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>KasTujuan">Kas Tujuan</label>
        <select class="form-control select2-form pilih-kas" name="id_kas_tujuan" id="<?php echo $Prefix; ?>KasTujuan" data-placeholder="Pilih kas tujuan" required>
            <?php echo OpsiKas($Conn); ?>
        </select>
        <div class="detail-kas"></div>
    </div>
</div>
<?php if (!empty($IjinSaldoAwal)) { ?>
<div class="row mb-3 bagian-saldo-awal d-none">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>KasSaldoAwal">Kas Tujuan</label>
        <select class="form-control select2-form pilih-kas" name="id_kas_tujuan" id="<?php echo $Prefix; ?>KasSaldoAwal" data-placeholder="Pilih kas yang belum memiliki catatan" required disabled>
            <?php echo OpsiKas($Conn, 0, true); ?>
        </select>
        <div class="detail-kas"></div>
    </div>
</div>
<?php } ?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>NominalMutasi">Nominal</label>
        <div class="input-group">
            <span class="input-group-text">Rp</span>
            <input type="text" inputmode="numeric" class="form-control input-rupiah" name="nominal" id="<?php echo $Prefix; ?>NominalMutasi" maxlength="17" required>
        </div>
    </div>
</div>
<div class="row mb-3 bagian-mutasi">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>MetodeMutasi">Metode Pembayaran</label>
        <select class="form-control" name="metode" id="<?php echo $Prefix; ?>MetodeMutasi" required>
            <option value="">Pilih</option>
            <?php foreach (DaftarMetode($Conn) as $metode) { ?>
                <option value="<?php echo Esc($metode); ?>"><?php echo Esc($metode); ?></option>
            <?php } ?>
        </select>
    </div>
</div>
<div class="row mb-3 bagian-mutasi">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>BiayaMutasi">Biaya Transfer (opsional)</label>
        <div class="input-group">
            <span class="input-group-text">Rp</span>
            <input type="text" inputmode="numeric" class="form-control input-rupiah" name="biaya" id="<?php echo $Prefix; ?>BiayaMutasi" maxlength="17">
        </div>
        <small>Biaya transfer ikut mengurangi kas asal</small>
    </div>
</div>
