<?php
    // Berkas pendukung: field form biaya operasional untuk modal tambah dan edit.
    // Pemanggil mengisi $DataBiayaOperasional saat edit; tanpa $DataBiayaOperasional field tampil kosong.
    if (!function_exists('TokenCsrf')) {
        http_response_code(404);
        exit;
    }
    $Prefix = empty($DataBiayaOperasional) ? 'Tambah' : 'Edit';
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>NamaBiayaOperasional">Biaya Operasional</label>
        <input type="text" class="form-control" name="nama_biaya_operasional" id="<?php echo $Prefix; ?>NamaBiayaOperasional" maxlength="255" placeholder="Contoh: Sewa Toko" value="<?php echo Esc($DataBiayaOperasional['nama_biaya_operasional'] ?? ''); ?>" required>
        <small>Nama biaya tidak boleh sama dengan yang sudah ada</small>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>KategoriBiayaOperasional">Kategori</label>
        <select class="form-control select2-form" name="kategori_biaya_operasional" id="<?php echo $Prefix; ?>KategoriBiayaOperasional" data-placeholder="Pilih atau ketik kategori baru" data-tags="true" data-maximum-input-length="255" required>
            <?php echo OpsiDariKolom($Conn, 'biaya_operasional', 'kategori_biaya_operasional', $DataBiayaOperasional['kategori_biaya_operasional'] ?? ''); ?>
        </select>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>DeskripsiBiayaOperasional">Deskripsi (opsional)</label>
        <textarea class="form-control" name="deskripsi_biaya_operasional" id="<?php echo $Prefix; ?>DeskripsiBiayaOperasional" rows="3" maxlength="1000"><?php echo Esc($DataBiayaOperasional['deskripsi_biaya_operasional'] ?? ''); ?></textarea>
    </div>
</div>
