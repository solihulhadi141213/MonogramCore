<?php
    // Berkas pendukung: field form kredensial Google untuk modal tambah dan edit.
    // Pemanggil mengisi $DataSettingGoogle saat edit; client secret yang tersimpan tidak pernah dikirim ke form.
    if (!function_exists('TokenCsrf')) {
        http_response_code(404);
        exit;
    }
    $ModeEdit = !empty($DataSettingGoogle);
    $Prefix   = $ModeEdit ? 'Edit' : 'Tambah';
    $Aktif    = (int)($DataSettingGoogle['status'] ?? 0) === 1;
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>NamaPengaturan">Nama Pengaturan</label>
        <input type="text" class="form-control" name="credential_env" id="<?php echo $Prefix; ?>NamaPengaturan" maxlength="255" placeholder="Contoh: Production" value="<?php echo Esc($DataSettingGoogle['credential_env'] ?? ''); ?>" required>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>ClientId">Client ID</label>
        <input type="text" class="form-control" name="client_id" id="<?php echo $Prefix; ?>ClientId" maxlength="255" spellcheck="false" placeholder="xxxxx.apps.googleusercontent.com" value="<?php echo Esc($DataSettingGoogle['client_id'] ?? ''); ?>" required>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>ClientSecret">Client Secret</label>
        <input type="text" class="form-control" name="client_secret" id="<?php echo $Prefix; ?>ClientSecret" maxlength="255" spellcheck="false" autocomplete="off"<?php echo $ModeEdit ? '' : ' required'; ?>>
        <?php if ($ModeEdit) { ?>
            <small>Kosongkan jika client secret tidak diubah</small>
        <?php } ?>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>Status">Status</label>
        <select class="form-control" name="status" id="<?php echo $Prefix; ?>Status" required>
            <option value="1"<?php echo $Aktif ? ' selected' : ''; ?>>Aktif</option>
            <option value="0"<?php echo $Aktif ? '' : ' selected'; ?>>Tidak Aktif</option>
        </select>
        <small>Hanya satu kredensial yang dapat aktif. Mengaktifkan kredensial ini akan menonaktifkan kredensial lain.</small>
    </div>
</div>
