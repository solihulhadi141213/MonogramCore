<?php
    // Berkas pendukung: isian harga, qty, satuan, diskon, dan batch untuk barang yang dipilih.
    // Pemanggil mengisi $DataBarang, $BarisLama (null jika rincian baru), dan $Konteks.
    if (!isset($DataBarang, $Konteks)) {
        http_response_code(404);
        exit;
    }
    $DaftarSatuan = SatuanBeli($Conn, $DataBarang, $Konteks);
    $DaftarBatch  = BatchPembelian($Conn, (int)$DataBarang['id_barang'], $Konteks);
    $Terakhir     = HargaBeliTerakhir($Conn, (int)$DataBarang['id_barang'], $Konteks);
    $HargaAwal    = $BarisLama === null ? HargaBeliAwal($DataBarang, $Terakhir, IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') === 'Ada') : (float)$BarisLama['harga'];

    // Diskon persen tersimpan sebagai persen, sedangkan diskon rupiah hanya memiliki nominal
    $DiskonPersen = (int)($BarisLama['diskon_persen'] ?? 0);
    $DiskonRupiah = $DiskonPersen === 0 ? (int)($BarisLama['diskon'] ?? 0) : 0;
    $BatchBaru    = $BarisLama !== null && empty($BarisLama['id_barang_bacth']) && trim((string)$BarisLama['no_batch']) !== '';
?>
<div class="mb-3">
    <small class="text-muted">Stok saat ini: <b><?php echo FormatAngka($DataBarang['stok_barang']) . ' ' . Esc($DataBarang['satuan_barang']); ?></b></small>
    <?php if ($Terakhir !== null) { ?>
        <br><small class="text-muted">Pembelian terakhir dari supplier ini: <b><?php echo TampilRupiah($Terakhir['harga']) . ' / ' . Esc($Terakhir['satuan']); ?></b> pada <?php echo UtcKeLokal($Terakhir['datetime_transaksi'], 'd/m/Y'); ?></small>
    <?php } ?>
</div>
<div class="row">
    <div class="col-6 mb-3">
        <label for="QtyRincian">QTY</label>
        <input type="number" class="form-control hitung-rincian" name="qty" id="QtyRincian" min="0.01" step="0.01" value="<?php echo $BarisLama === null ? 1 : (float)$BarisLama['qty']; ?>" required>
    </div>
    <div class="col-6 mb-3">
        <label for="SatuanRincian">Satuan</label>
        <select class="form-control" name="satuan" id="SatuanRincian" required>
            <?php foreach ($DaftarSatuan as $satuan => $konversi) { ?>
                <option value="<?php echo Esc($satuan); ?>" data-konversi="<?php echo $konversi; ?>"<?php echo (string)$satuan === ($BarisLama['satuan'] ?? '') ? ' selected' : ''; ?>><?php echo Esc($satuan) . ($konversi === 1.0 ? '' : ' (isi ' . FormatAngka($konversi) . ')'); ?></option>
            <?php } ?>
        </select>
    </div>
</div>
<div class="mb-3">
    <label for="HargaRincian">Harga Beli per Satuan</label>
    <div class="input-group">
        <span class="input-group-text">Rp</span>
        <input type="text" inputmode="numeric" class="form-control input-rupiah hitung-rincian" name="harga" id="HargaRincian" maxlength="17" value="<?php echo RupiahUntukInput($HargaAwal); ?>" required>
    </div>
    <small>Harga sebelum diskon dan PPN. Isi 0 jika barang diterima gratis</small>
</div>
<div class="mb-3">
    <label for="DiskonRincian">Diskon Manual (opsional)</label>
    <div class="input-group">
        <select class="form-control hitung-rincian" name="jenis_diskon" id="JenisDiskonRincian" aria-label="Jenis diskon">
            <option value="Rupiah">Rupiah (Rp)</option>
            <option value="Persen"<?php echo $DiskonPersen > 0 ? ' selected' : ''; ?>>Persen (%)</option>
        </select>
        <input type="text" inputmode="numeric" class="form-control input-rupiah hitung-rincian" name="diskon" id="DiskonRincian" maxlength="17" placeholder="0" value="<?php echo $DiskonPersen + $DiskonRupiah > 0 ? RupiahUntukInput($DiskonPersen + $DiskonRupiah) : ''; ?>">
    </div>
    <small>Potongan untuk seluruh QTY baris ini, dalam nominal atau persen</small>
</div>
<div class="mb-3">
    <label for="BatchRincian">Batch (opsional)</label>
    <select class="form-control" name="id_barang_bacth" id="BatchRincian">
        <option value="">Tanpa batch</option>
        <?php foreach ($DaftarBatch as $id_batch => $batch) { ?>
            <option value="<?php echo (int)$id_batch; ?>"<?php echo (int)$id_batch === (int)($BarisLama['id_barang_bacth'] ?? 0) ? ' selected' : ''; ?>><?php echo Esc($batch['no_batch']) . ' - kedaluwarsa ' . TampilTanggal($batch['expired_date']) . ' - sisa ' . FormatAngka($batch['qty_batch']); ?></option>
        <?php } ?>
        <option value="baru"<?php echo $BatchBaru ? ' selected' : ''; ?>>+ Batch baru</option>
    </select>
</div>
<div class="row bagian-batch-baru<?php echo $BatchBaru ? '' : ' d-none'; ?>">
    <div class="col-md-12 mb-3">
        <label for="NoBatchRincian">No Batch</label>
        <input type="text" class="form-control" name="no_batch" id="NoBatchRincian" maxlength="50" value="<?php echo $BatchBaru ? Esc($BarisLama['no_batch']) : ''; ?>" required<?php echo $BatchBaru ? '' : ' disabled'; ?>>
    </div>
    <div class="col-6 mb-3">
        <label for="KedaluwarsaRincian">Tanggal Kedaluwarsa</label>
        <input type="date" class="form-control" name="expired_date" id="KedaluwarsaRincian" value="<?php echo $BatchBaru ? Esc($BarisLama['expired_date']) : ''; ?>" required<?php echo $BatchBaru ? '' : ' disabled'; ?>>
    </div>
    <div class="col-6 mb-3">
        <label for="PeringatanRincian">Tanggal Peringatan</label>
        <input type="date" class="form-control" name="reminder_date" id="PeringatanRincian" value="<?php echo $BatchBaru ? Esc($BarisLama['reminder_date']) : ''; ?>" required<?php echo $BatchBaru ? '' : ' disabled'; ?>>
    </div>
</div>
<div class="row mb-2">
    <div class="col-6">Subtotal</div>
    <div class="col-6 text-end" id="SubtotalRincian">Rp 0</div>
</div>
<div class="row mb-2">
    <div class="col-6">Diskon</div>
    <div class="col-6 text-end text-danger" id="NilaiDiskonRincian">Rp 0</div>
</div>
<div class="row mb-3">
    <div class="col-6"><b>Total</b></div>
    <div class="col-6 text-end"><b id="TotalRincian">Rp 0</b></div>
</div>
