<?php
    // Validasi izin edit dan siapkan nilai yang aman ditampilkan.
    $KodeIzin  = 'Edit Email Gateway';
    $WajibData = true;
    include "_ValidasiRequest.php";
    $Nilai     = array_map(function ($nilai) { return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8'); }, $DataEmail);
    $csrfToken = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
    $Kunci     = $IjinKelolaPassword ? '' : 'readonly';
?>
    <input type="hidden" name="id_setting_email_gateway" value="<?php echo $id_setting_email_gateway; ?>">
    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
    <div class="row mb-3">
        <div class="col-md-12">
            <label for="email_gateway_edit">Email</label>
            <input type="email" name="email_gateway" id="email_gateway_edit" class="form-control" maxlength="255" value="<?php echo $Nilai['email_gateway']; ?>" required>
        </div>
    </div>
    <?php if ($IjinKelolaPassword) { ?>
        <div class="row mb-3">
            <div class="col-md-12">
                <label for="password_gateway_edit">Password Email</label>
                <input type="password" name="password_gateway" id="password_gateway_edit" class="form-control" autocomplete="new-password">
                <small class="text-muted">Kosongkan jika password tidak diubah.</small>
            </div>
        </div>
    <?php } ?>
    <div class="row mb-3">
        <div class="col-md-12">
            <label for="nama_pengirim_edit">Nama Pengirim</label>
            <input type="text" name="nama_pengirim" id="nama_pengirim_edit" class="form-control" maxlength="255" value="<?php echo $Nilai['nama_pengirim']; ?>" required>
        </div>
    </div>
    <div class="row mb-3">
        <div class="col-md-8">
            <label for="url_provider_edit">URL Provider</label>
            <input type="text" name="url_provider" id="url_provider_edit" class="form-control" maxlength="255" value="<?php echo $Nilai['url_provider']; ?>" required <?php echo $Kunci; ?>>
        </div>
        <div class="col-md-4">
            <label for="port_gateway_edit">Port</label>
            <input type="number" name="port_gateway" id="port_gateway_edit" class="form-control" min="1" max="65535" value="<?php echo $Nilai['port_gateway']; ?>" required <?php echo $Kunci; ?>>
        </div>
    </div>
    <div class="row mb-3">
        <div class="col-md-12">
            <label for="url_service_edit">URL Service</label>
            <input type="url" name="url_service" id="url_service_edit" class="form-control" maxlength="255" value="<?php echo $Nilai['url_service']; ?>" required <?php echo $Kunci; ?>>
            <?php if (!$IjinKelolaPassword) { ?>
                <small class="text-muted">Password, URL provider, port, dan URL service hanya dapat diubah oleh pengguna dengan izin kelola password.</small>
            <?php } ?>
        </div>
    </div>
    <div class="row mb-3">
        <div class="col-md-12">
            <label for="status_edit">Status</label>
            <select name="status" id="status_edit" class="form-control">
                <option value="1" <?php echo (int)$DataEmail['status'] === 1 ? 'selected' : ''; ?>>Aktif</option>
                <option value="0" <?php echo (int)$DataEmail['status'] === 1 ? '' : 'selected'; ?>>Tidak Aktif</option>
            </select>
            <small class="text-muted">Mengaktifkan profil ini akan menonaktifkan profil lain.</small>
        </div>
    </div>
