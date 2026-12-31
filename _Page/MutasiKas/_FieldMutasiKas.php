<?php
    // Berkas pendukung: field form tambah dan edit mutasi kas; form edit mengisi $DataMutasi.
    // Bagian dengan class bagian-saldo-awal dan bagian-mutasi ditampilkan bergantian oleh MutasiKas.js sesuai checkbox Saldo Awal.
    if (!defined('SUMBER_MUTASI')) {
        http_response_code(404);
        exit;
    }
    $ModeEdit      = !empty($DataMutasi);
    $EditSaldoAwal = $ModeEdit && $DataMutasi['kategori_transaksi'] === 'Saldo Awal';
    $PilihJenis    = !$ModeEdit && !empty($IjinSaldoAwal);
    $Prefix        = $ModeEdit ? 'Edit' : 'Tambah';
    $Waktu         = $ModeEdit ? UtcKeLokal($DataMutasi['datetime_transaksi'], 'Y-m-d\TH:i') : WaktuLokal('Y-m-d\TH:i');
    $IdAsal        = (int)($DataMutasi['id_kas_asal'] ?? 0);
    $IdTujuan      = (int)($DataMutasi['id_kas_tujuan'] ?? 0);

    // Jumlah kas terpilih langsung ditampilkan pada form edit
    $InfoKas = fn($id) => $id > 0 ? DetailKas($Conn, AmbilBaris($Conn, 'kas', 'id_kas', (string)$id), (int)$DataMutasi['id_transaksi']) : '';
?>
<?php if ($PilihJenis) { ?>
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
        <input type="datetime-local" class="form-control" name="datetime_transaksi" id="<?php echo $Prefix; ?>WaktuMutasi" value="<?php echo Esc($Waktu); ?>" required>
        <small>Mengikuti zona waktu anda (<?php echo Esc(WaktuLokal('T')); ?>)</small>
    </div>
</div>
<?php if (!$EditSaldoAwal) { ?>
<div class="row mb-3 bagian-mutasi">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>KasAsal">Kas Asal</label>
        <select class="form-control select2-form pilih-kas" name="id_kas_asal" id="<?php echo $Prefix; ?>KasAsal" data-placeholder="Pilih kas asal" required>
            <?php echo OpsiKas($Conn, $IdAsal); ?>
        </select>
        <div class="detail-kas"><?php echo $InfoKas($IdAsal); ?></div>
    </div>
</div>
<div class="row mb-3 bagian-mutasi">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>KasTujuan">Kas Tujuan</label>
        <select class="form-control select2-form pilih-kas" name="id_kas_tujuan" id="<?php echo $Prefix; ?>KasTujuan" data-placeholder="Pilih kas tujuan" required>
            <?php echo OpsiKas($Conn, $IdTujuan); ?>
        </select>
        <div class="detail-kas"><?php echo $InfoKas($IdTujuan); ?></div>
    </div>
</div>
<?php } ?>
<?php if ($PilihJenis || $EditSaldoAwal) { ?>
<div class="row mb-3 bagian-saldo-awal<?php echo $EditSaldoAwal ? '' : ' d-none'; ?>">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>KasSaldoAwal">Kas Tujuan</label>
        <select class="form-control select2-form pilih-kas" name="id_kas_tujuan" id="<?php echo $Prefix; ?>KasSaldoAwal" data-placeholder="Pilih kas yang belum memiliki catatan" required<?php echo $EditSaldoAwal ? '' : ' disabled'; ?>>
            <?php echo OpsiKas($Conn, $IdTujuan, true); ?>
        </select>
        <div class="detail-kas"><?php echo $InfoKas($IdTujuan); ?></div>
    </div>
</div>
<?php } ?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>NominalMutasi">Nominal</label>
        <div class="input-group">
            <span class="input-group-text">Rp</span>
            <input type="text" inputmode="numeric" class="form-control input-rupiah" name="nominal" id="<?php echo $Prefix; ?>NominalMutasi" maxlength="17" value="<?php echo $ModeEdit ? RupiahUntukInput($DataMutasi['jumlah']) : ''; ?>" required>
        </div>
    </div>
</div>
<?php if (!$EditSaldoAwal) { ?>
<div class="row mb-3 bagian-mutasi">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>MetodeMutasi">Metode Pembayaran</label>
        <select class="form-control" name="metode" id="<?php echo $Prefix; ?>MetodeMutasi" required>
            <option value="">Pilih</option>
            <?php foreach (DaftarMetode($Conn) as $metode) { ?>
                <option value="<?php echo Esc($metode); ?>"<?php echo $metode === ($DataMutasi['metode'] ?? '') ? ' selected' : ''; ?>><?php echo Esc($metode); ?></option>
            <?php } ?>
        </select>
    </div>
</div>
<div class="row mb-3 bagian-mutasi">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>BiayaMutasi">Biaya Transfer (opsional)</label>
        <div class="input-group">
            <span class="input-group-text">Rp</span>
            <input type="text" inputmode="numeric" class="form-control input-rupiah" name="biaya" id="<?php echo $Prefix; ?>BiayaMutasi" maxlength="17" value="<?php echo $ModeEdit && $DataMutasi['biaya'] > 0 ? RupiahUntukInput($DataMutasi['biaya']) : ''; ?>">
        </div>
        <small>Biaya transfer ikut mengurangi kas asal</small>
    </div>
</div>
<?php } ?>
