<?php
    // Berkas pendukung: isian harga, satuan, batch, dan qty untuk barang yang dipilih.
    // Pemanggil mengisi $DataBarang, $BarisLama (null jika rincian baru), dan $Konteks.
    if (!isset($DataBarang, $Konteks)) {
        http_response_code(404);
        exit;
    }
    $DaftarHarga  = array_filter(HargaPerKategori($Conn, (int)$DataBarang['id_barang']), fn($harga) => $harga['harga'] !== null);
    $DaftarSatuan = SatuanJual($Conn, $DataBarang);
    $DaftarBatch  = BatchPenjualan($Conn, (int)$DataBarang['id_barang'], $Konteks);
    $Diskon       = DiskonBerlaku($Conn, (int)$DataBarang['id_barang'], $Konteks['waktu'], $Konteks['member_aktif']);
    $Stok         = (float)$DataBarang['stok_barang'] + ($Konteks['asal']['barang'][(int)$DataBarang['id_barang']] ?? 0);

    // Rincian lama pada mode edit dapat mempertahankan harga, satuan, dan diskon saat transaksi dibuat
    $Asal       = $BarisLama === null ? null : RincianAsal($BarisLama, $Konteks);
    $DiskonAsal = $Asal !== null && $Konteks['diskon_tetap'] ? (int)$Asal['diskon_persen'] : $Diskon;
    if ($Asal !== null) {
        $DaftarSatuan[$Asal['satuan']] = (float)$Asal['konversi'];
    }

    // Potongan yang pernah diketik kasir pada baris ini
    $PotonganManual = $BarisLama === null ? 0 : DiskonManual($BarisLama);

    // Rincian baru memakai batch yang paling dekat kedaluwarsa
    $BatchAktif = $BarisLama === null ? (int)($DaftarBatch[0]['id_barang_bacth'] ?? 0) : (int)$BarisLama['id_barang_bacth'];
    if (empty($DaftarHarga) && $Asal === null) {
        PesanGagal('Harga jual barang ini belum diisi. Lengkapi dulu melalui Master Barang.');
    }
?>
<div class="mb-3">
    <small class="text-muted">Stok tersedia: <b><?php echo FormatAngka($Stok) . ' ' . Esc($DataBarang['satuan_barang']); ?></b></small>
</div>
<div class="mb-3">
    <label for="HargaRincian">Harga</label>
    <select class="form-control hitung-rincian" name="id_barang_kategori_harga" id="HargaRincian" required>
        <?php if ($Asal !== null) { ?>
            <option value="0" data-harga="<?php echo (int)$Asal['harga'] / (float)$Asal['konversi']; ?>" data-satuan="<?php echo Esc($Asal['satuan']); ?>" data-diskon="<?php echo $DiskonAsal; ?>" selected>Harga saat transaksi - <?php echo TampilRupiah($Asal['harga']) . ' / ' . Esc($Asal['satuan']); ?></option>
        <?php } ?>
        <?php foreach ($DaftarHarga as $harga) { ?>
            <option value="<?php echo (int)$harga['id_barang_kategori_harga']; ?>" data-harga="<?php echo (float)$harga['harga']; ?>" data-diskon="<?php echo $Diskon; ?>"<?php echo (int)$harga['id_barang_kategori_harga'] === (int)($BarisLama['id_barang_kategori_harga'] ?? 0) ? ' selected' : ''; ?>><?php echo Esc($harga['kategori_harga']) . ' - ' . TampilRupiah($harga['harga']); ?></option>
        <?php } ?>
    </select>
</div>
<div class="row">
    <div class="col-6 mb-3">
        <label for="QtyRincian">QTY</label>
        <input type="number" class="form-control hitung-rincian" name="qty" id="QtyRincian" min="0.01" step="0.01" value="<?php echo $BarisLama === null ? 1 : (float)$BarisLama['qty']; ?>" required>
    </div>
    <div class="col-6 mb-3">
        <label for="SatuanRincian">Satuan</label>
        <select class="form-control hitung-rincian" name="satuan" id="SatuanRincian" required>
            <?php foreach ($DaftarSatuan as $satuan => $konversi) { ?>
                <option value="<?php echo Esc($satuan); ?>" data-konversi="<?php echo $konversi; ?>"<?php echo (string)$satuan === ($BarisLama['satuan'] ?? '') ? ' selected' : ''; ?>><?php echo Esc($satuan) . ($konversi === 1.0 ? '' : ' (isi ' . FormatAngka($konversi) . ')'); ?></option>
            <?php } ?>
        </select>
    </div>
</div>
<?php if (!empty($DaftarBatch) || $BatchAktif > 0) { ?>
<div class="mb-3">
    <label for="BatchRincian">Batch (opsional)</label>
    <select class="form-control" name="id_barang_bacth" id="BatchRincian">
        <option value="">Tanpa batch</option>
        <?php foreach ($DaftarBatch as $batch) { ?>
            <option value="<?php echo (int)$batch['id_barang_bacth']; ?>"<?php echo (int)$batch['id_barang_bacth'] === $BatchAktif ? ' selected' : ''; ?>><?php echo Esc($batch['no_batch']) . ' - kedaluwarsa ' . TampilTanggal($batch['expired_date']) . ' - sisa ' . FormatAngka($batch['qty_batch']); ?></option>
        <?php } ?>
    </select>
</div>
<?php } ?>
<div class="mb-3">
    <label for="DiskonManualRincian">Diskon Manual (opsional)</label>
    <div class="input-group">
        <span class="input-group-text">Rp</span>
        <input type="text" inputmode="numeric" class="form-control input-rupiah hitung-rincian" name="diskon_manual" id="DiskonManualRincian" maxlength="17" placeholder="0" value="<?php echo $PotonganManual > 0 ? RupiahUntukInput($PotonganManual) : ''; ?>">
    </div>
    <small>Potongan untuk seluruh QTY baris ini, ditambahkan setelah diskon otomatis jika ada</small>
</div>
<div class="row mb-2">
    <div class="col-6">Subtotal</div>
    <div class="col-6 text-end" id="SubtotalRincian">Rp 0</div>
</div>
<div class="row mb-2 d-none">
    <div class="col-6">Diskon (<span id="PersenRincian">0</span>%)</div>
    <div class="col-6 text-end text-danger" id="DiskonRincian">Rp 0</div>
</div>
<div class="row mb-2 d-none">
    <div class="col-6">Diskon Manual</div>
    <div class="col-6 text-end text-danger" id="NilaiDiskonManual">Rp 0</div>
</div>
<div class="row mb-3">
    <div class="col-6"><b>Total</b></div>
    <div class="col-6 text-end"><b id="TotalRincian">Rp 0</b></div>
</div>
