<?php
    // Berkas pendukung: field form tambah dan edit pembayaran penjualan atau pengembalian uang retur.
    // Pemanggil mengisi $DataPenjualan dan $DataBayar (null pada form tambah).
    if (!isset($DataPenjualan)) {
        http_response_code(404);
        exit;
    }
    $Prefix  = $DataBayar === null ? 'TambahBayar' : 'EditBayar';
    $sebutan = $DataPenjualan['kategori_transaksi'] === 'Penjualan' ? 'piutang' : 'utang';
    $nominal = $DataBayar === null ? 0 : (int)$DataBayar['nominal'];
    $sisa    = (int)$DataPenjualan['selisih'] + $nominal;
    echo '<input type="hidden" name="versi" value="' . VersiPenjualan($Conn, (int)$DataPenjualan['id_transaksi']) . '">';
    // Persetujuan diisi Penjualan.js jika pengguna menyetujui kas menjadi minus
    echo '<input type="hidden" name="persetujuan" value="">';
    BarisDetail('Kode', Esc($DataPenjualan['kode_transaksi']));
    BarisDetail($DataBayar === null ? 'Sisa ' . ucfirst($sebutan) : 'Maksimal Pembayaran', '<b>' . TampilJumlahKas($sisa) . '</b>');
?>
<div class="mb-3">
    <label for="<?php echo $Prefix; ?>Waktu">Tanggal dan Jam Pembayaran</label>
    <input type="datetime-local" class="form-control" name="datetime_pembayaran" id="<?php echo $Prefix; ?>Waktu" value="<?php echo $DataBayar === null ? WaktuLokal('Y-m-d\TH:i') : UtcKeLokal($DataBayar['datetime_pembayaran'], 'Y-m-d\TH:i'); ?>" required>
    <small>Mengikuti zona waktu anda (<?php echo Esc(WaktuLokal('T')); ?>)</small>
</div>
<div class="mb-3">
    <label for="<?php echo $Prefix; ?>Nominal">Nominal Pembayaran</label>
    <div class="input-group">
        <span class="input-group-text">Rp</span>
        <input type="text" inputmode="numeric" class="form-control input-rupiah input-nominal-bayar" name="nominal" id="<?php echo $Prefix; ?>Nominal" data-sisa="<?php echo $sisa; ?>" data-sebutan="<?php echo $sebutan; ?>" value="<?php echo $nominal > 0 ? RupiahUntukInput($nominal) : ''; ?>" maxlength="17" required>
        <button type="button" class="btn btn-outline-secondary tombol-lunasi">Lunasi</button>
    </div>
    <small class="info-nominal"></small>
</div>
<div class="mb-3">
    <label for="<?php echo $Prefix; ?>Metode">Metode Pembayaran</label>
    <select class="form-control" name="metode" id="<?php echo $Prefix; ?>Metode" required>
        <option value="">Pilih</option>
        <?php foreach (DaftarMetode($Conn) as $metode) { ?>
            <option value="<?php echo Esc($metode); ?>"<?php echo $metode === ($DataBayar['metode'] ?? '') ? ' selected' : ''; ?>><?php echo Esc($metode); ?></option>
        <?php } ?>
    </select>
</div>
<div class="mb-3">
    <label for="<?php echo $Prefix; ?>Kas"><?php echo $sebutan === 'piutang' ? 'Masuk ke Kas' : 'Keluar dari Kas'; ?></label>
    <select class="form-control" name="id_kas" id="<?php echo $Prefix; ?>Kas" required>
        <?php echo OpsiKas($Conn, (int)($DataBayar['id_kas'] ?? 0)); ?>
    </select>
</div>
<?php
    // Tanggal tempo diminta jika transaksi menjadi belum lunas tetapi belum memiliki tempo
    if (empty($DataPenjualan['tanggal_tempo'])) {
        $TempoTampil = false;
        include "../TransaksiOperasional/_FieldTempoOperasional.php";
    }
?>
