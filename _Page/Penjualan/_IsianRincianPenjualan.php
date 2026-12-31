<?php
    // Berkas pendukung: isian harga, satuan, batch, dan qty untuk barang yang dipilih.
    // Pemanggil mengisi $DataBarang, $BarisLama (null jika rincian baru), dan $Konteks.
    if (!isset($DataBarang, $Konteks)) {
        http_response_code(404);
        exit;
    }
    $DaftarHarga  = array_filter(HargaPerKategori($Conn, (int)$DataBarang['id_barang']), fn($harga) => $harga['harga'] !== null);
    $DaftarSatuan = SatuanJual($Conn, $DataBarang);
    $DaftarBatch  = BatchDapatDijual($Conn, (int)$DataBarang['id_barang'], $Konteks['tanggal']);
    $Diskon       = DiskonBerlaku($Conn, (int)$DataBarang['id_barang'], $Konteks['waktu'], $Konteks['anggota'] !== null);

    // Rincian baru memakai batch yang paling dekat kedaluwarsa
    $BatchAktif = $BarisLama === null ? (int)($DaftarBatch[0]['id_barang_bacth'] ?? 0) : (int)$BarisLama['id_barang_bacth'];
    if (empty($DaftarHarga)) {
        PesanGagal('Harga jual barang ini belum diisi. Lengkapi dulu melalui Master Barang.');
    }
?>
<div class="mb-3">
    <small class="text-muted">Stok tersedia: <b><?php echo FormatAngka($DataBarang['stok_barang']) . ' ' . Esc($DataBarang['satuan_barang']); ?></b></small>
</div>
<div class="mb-3">
    <label for="HargaRincian">Harga</label>
    <select class="form-control hitung-rincian" name="id_barang_kategori_harga" id="HargaRincian" required>
        <?php foreach ($DaftarHarga as $harga) { ?>
            <option value="<?php echo (int)$harga['id_barang_kategori_harga']; ?>" data-harga="<?php echo (float)$harga['harga']; ?>"<?php echo (int)$harga['id_barang_kategori_harga'] === (int)($BarisLama['id_barang_kategori_harga'] ?? 0) ? ' selected' : ''; ?>><?php echo Esc($harga['kategori_harga']) . ' - ' . TampilRupiah($harga['harga']); ?></option>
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
<div class="row mb-2">
    <div class="col-6">Subtotal</div>
    <div class="col-6 text-end" id="SubtotalRincian">Rp 0</div>
</div>
<div class="row mb-2<?php echo $Diskon > 0 ? '' : ' d-none'; ?>">
    <div class="col-6">Diskon (<?php echo $Diskon; ?>%)</div>
    <div class="col-6 text-end text-danger" id="DiskonRincian" data-persen="<?php echo $Diskon; ?>">Rp 0</div>
</div>
<div class="row mb-3">
    <div class="col-6"><b>Total</b></div>
    <div class="col-6 text-end"><b id="TotalRincian">Rp 0</b></div>
</div>
