<?php
    // Berkas pendukung: field form kategori harga untuk modal tambah dan edit.
    // Pemanggil mengisi $DataKategoriHarga saat edit; tanpa $DataKategoriHarga field tampil kosong.
    if (!function_exists('TokenCsrf')) {
        http_response_code(404);
        exit;
    }
    $Prefix = empty($DataKategoriHarga) ? 'Tambah' : 'Edit';
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>NamaKategoriHarga">Kategori Harga</label>
        <input type="text" class="form-control" name="kategori_harga" id="<?php echo $Prefix; ?>NamaKategoriHarga" maxlength="50" placeholder="Contoh: Retail" value="<?php echo Esc($DataKategoriHarga['kategori_harga'] ?? ''); ?>" required>
        <small>Nama kategori tidak boleh sama dengan yang sudah ada</small>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>KeteranganKategoriHarga">Keterangan (opsional)</label>
        <textarea class="form-control" name="keterangan" id="<?php echo $Prefix; ?>KeteranganKategoriHarga" rows="3" maxlength="255"><?php echo Esc($DataKategoriHarga['keterangan'] ?? ''); ?></textarea>
    </div>
</div>