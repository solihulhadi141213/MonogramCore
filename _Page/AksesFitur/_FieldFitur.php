<?php
    // Berkas pendukung: field form fitur untuk modal tambah dan edit.
    // Pemanggil mengisi $DataFitur saat edit; tanpa $DataFitur field tampil kosong.
    if (!function_exists('TokenCsrf')) {
        http_response_code(404);
        exit;
    }
    $PrefixFitur = empty($DataFitur) ? 'Tambah' : 'Edit';
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $PrefixFitur; ?>NamaFitur">Nama Fitur</label>
        <input type="text" class="form-control" name="nama" id="<?php echo $PrefixFitur; ?>NamaFitur" maxlength="100" value="<?php echo Esc($DataFitur['nama'] ?? ''); ?>" required>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $PrefixFitur; ?>KategoriFitur">Kategori Fitur</label>
        <select class="form-control select2-form" name="kategori" id="<?php echo $PrefixFitur; ?>KategoriFitur" data-placeholder="Pilih atau ketik kategori baru" data-tags="true" data-maximum-input-length="50" required>
            <option value=""></option>
            <?php
                // Pilihan kategori dari fitur yang sudah ada; kategori baru dapat diketik langsung
                foreach ($Conn->query("SELECT DISTINCT kategori FROM akses_fitur ORDER BY kategori ASC") as $data) {
                    echo '<option value="' . Esc($data['kategori']) . '"' . ($data['kategori'] === ($DataFitur['kategori'] ?? null) ? ' selected' : '') . '>' . Esc($data['kategori']) . '</option>';
                }
            ?>
        </select>
        <small>Pilih kategori yang ada atau ketik kategori baru</small>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $PrefixFitur; ?>KodeFitur">Kode Fitur</label>
        <div class="input-group">
            <input type="text" class="form-control" name="kode" id="<?php echo $PrefixFitur; ?>KodeFitur" minlength="6" maxlength="32" value="<?php echo Esc($DataFitur['kode'] ?? ''); ?>" required>
            <button type="button" class="btn btn-dark generate-kode" title="Buat Kode Acak" aria-label="Buat Kode Acak">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
        </div>
        <small>6-32 karakter dan harus sama dengan kode yang diperiksa aplikasi</small>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $PrefixFitur; ?>KeteranganFitur">Keterangan</label>
        <textarea name="keterangan" id="<?php echo $PrefixFitur; ?>KeteranganFitur" class="form-control" maxlength="500" required><?php echo Esc($DataFitur['keterangan'] ?? ''); ?></textarea>
    </div>
</div>
