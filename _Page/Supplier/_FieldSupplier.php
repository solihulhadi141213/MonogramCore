<?php
    // Berkas pendukung: field form supplier untuk modal tambah dan edit.
    // Pemanggil mengisi $DataSupplier saat edit; tanpa $DataSupplier field tampil kosong.
    if (!function_exists('TokenCsrf')) {
        http_response_code(404);
        exit;
    }
    $PrefixSupplier = empty($DataSupplier) ? 'Tambah' : 'Edit';

    // Pilihan bank diambil dari bank yang sudah dipakai supplier
    $BankSupplier = (string)($DataSupplier['rekening_bank'] ?? '');
    $DaftarBank   = array_column($Conn->query("SELECT DISTINCT rekening_bank FROM supplier WHERE rekening_bank IS NOT NULL AND rekening_bank <> '' ORDER BY rekening_bank ASC")->fetch_all(MYSQLI_ASSOC), 'rekening_bank');
    // DISTINCT menyatukan huruf besar dan kecil, jadi bank milik data ini dipastikan tetap ada di pilihan
    if ($BankSupplier !== '' && !in_array($BankSupplier, $DaftarBank, true)) {
        array_unshift($DaftarBank, $BankSupplier);
    }
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $PrefixSupplier; ?>NamaSupplier">Nama Supplier</label>
        <input type="text" class="form-control" name="nama_supplier" id="<?php echo $PrefixSupplier; ?>NamaSupplier" maxlength="255" value="<?php echo Esc($DataSupplier['nama_supplier'] ?? ''); ?>" required>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $PrefixSupplier; ?>KontakSupplier">Kontak</label>
        <input type="text" inputmode="tel" class="form-control" name="kontak_supplier" id="<?php echo $PrefixSupplier; ?>KontakSupplier" maxlength="20" placeholder="081234567890" value="<?php echo Esc($DataSupplier['kontak_supplier'] ?? ''); ?>">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $PrefixSupplier; ?>EmailSupplier">Email</label>
        <input type="email" class="form-control" name="email_supplier" id="<?php echo $PrefixSupplier; ?>EmailSupplier" maxlength="255" placeholder="email@domain.com" value="<?php echo Esc($DataSupplier['email_supplier'] ?? ''); ?>">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $PrefixSupplier; ?>AlamatSupplier">Alamat</label>
        <textarea class="form-control" name="alamat_supplier" id="<?php echo $PrefixSupplier; ?>AlamatSupplier" maxlength="1000"><?php echo Esc($DataSupplier['alamat_supplier'] ?? ''); ?></textarea>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $PrefixSupplier; ?>BankSupplier">Nama Bank</label>
        <select class="form-control select2-form" name="rekening_bank" id="<?php echo $PrefixSupplier; ?>BankSupplier" data-placeholder="Pilih atau ketik nama bank baru" data-tags="true" data-allow-clear="true" data-maximum-input-length="255">
            <option value=""></option>
            <?php
                foreach ($DaftarBank as $bank) {
                    echo '<option value="' . Esc($bank) . '"' . ($bank === $BankSupplier ? ' selected' : '') . '>' . Esc($bank) . '</option>';
                }
            ?>
        </select>
        <small>Pilih bank yang ada atau ketik nama bank baru</small>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $PrefixSupplier; ?>NomorRekeningSupplier">Nomor Rekening</label>
        <input type="text" inputmode="numeric" class="form-control" name="rekening_nomor" id="<?php echo $PrefixSupplier; ?>NomorRekeningSupplier" maxlength="50" value="<?php echo Esc($DataSupplier['rekening_nomor'] ?? ''); ?>">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $PrefixSupplier; ?>AnRekeningSupplier">Atas Nama Rekening</label>
        <input type="text" class="form-control" name="rekening_an" id="<?php echo $PrefixSupplier; ?>AnRekeningSupplier" maxlength="255" value="<?php echo Esc($DataSupplier['rekening_an'] ?? ''); ?>">
        <small>Rekening boleh dikosongkan. Jika diisi, nama bank dan nomor rekening wajib lengkap</small>
    </div>
</div>
