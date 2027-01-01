<?php
    // Berkas pendukung: field data utama dokumentasi.
    // Pemanggil mengisi $Prefix (pembeda ID input), $Bagian (field yang ditampilkan), dan $DataDokumentasi.
    if (empty($Bagian) || !function_exists('BacaDokumentasi')) {
        http_response_code(404);
        exit;
    }
?>
<?php if (in_array('Judul', $Bagian, true)) { ?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>Judul">Judul</label>
        <input type="text" class="form-control" name="Judul" id="<?php echo $Prefix; ?>Judul" maxlength="150" value="<?php echo Esc($DataDokumentasi['Judul']); ?>" required>
        <small>Judul tidak boleh sama dengan yang sudah ada</small>
    </div>
</div>
<?php } ?>
<?php if (in_array('Kategori', $Bagian, true)) { ?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>Kategori">Kategori</label>
        <select class="form-control select2-form" name="Kategori" id="<?php echo $Prefix; ?>Kategori" data-placeholder="Pilih atau ketik kategori baru" data-tags="true" data-maximum-input-length="100" required>
            <option value=""></option>
            <?php
                foreach (KategoriDokumentasi() as $kategori) {
                    echo '<option value="' . Esc($kategori) . '"' . ($kategori === $DataDokumentasi['Kategori'] ? ' selected' : '') . '>' . Esc($kategori) . '</option>';
                }
            ?>
        </select>
    </div>
</div>
<?php } ?>
<?php if (in_array('Author', $Bagian, true)) { ?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>Author">Author</label>
        <input type="text" class="form-control" name="CreatBy" id="<?php echo $Prefix; ?>Author" maxlength="100" value="<?php echo Esc($DataDokumentasi['CreatBy']); ?>" required>
    </div>
</div>
<?php } ?>
<?php if (in_array('Tanggal', $Bagian, true)) { ?>
<div class="row mb-3">
    <div class="col-6">
        <label for="<?php echo $Prefix; ?>Tanggal">Tanggal</label>
        <input type="date" class="form-control" name="tanggal" id="<?php echo $Prefix; ?>Tanggal" value="<?php echo UtcKeLokal($DataDokumentasi['CreateAt'], 'Y-m-d'); ?>" required>
    </div>
    <div class="col-6">
        <label for="<?php echo $Prefix; ?>Jam">Jam</label>
        <input type="time" class="form-control" name="jam" id="<?php echo $Prefix; ?>Jam" value="<?php echo UtcKeLokal($DataDokumentasi['CreateAt'], 'H:i'); ?>" required>
    </div>
</div>
<?php } ?>
<?php if (in_array('Deskripsi', $Bagian, true)) { ?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>Deskripsi">Deskripsi</label>
        <textarea class="form-control" name="Deskripsi" id="<?php echo $Prefix; ?>Deskripsi" rows="3" maxlength="1000" required><?php echo Esc($DataDokumentasi['Deskripsi']); ?></textarea>
    </div>
</div>
<?php } ?>
