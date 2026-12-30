<?php
    // Berkas pendukung: field form kas untuk modal tambah dan edit.
    // Pemanggil mengisi $DataKas saat edit; tanpa $DataKas field tampil kosong.
    if (!function_exists('TokenCsrf')) {
        http_response_code(404);
        exit;
    }
    $PrefixKas = empty($DataKas) ? 'Tambah' : 'Edit';
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $PrefixKas; ?>NamaKas">Nama Kas</label>
        <input type="text" class="form-control" name="nama_kas" id="<?php echo $PrefixKas; ?>NamaKas" maxlength="255" placeholder="Contoh: Brankas Toko" value="<?php echo Esc($DataKas['nama_kas'] ?? ''); ?>" required>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $PrefixKas; ?>BankKas">Nama Bank</label>
        <select class="form-control select2-form" name="rekening_bank" id="<?php echo $PrefixKas; ?>BankKas" data-placeholder="Pilih atau ketik nama bank baru" data-tags="true" data-allow-clear="true" data-maximum-input-length="255">
            <?php echo OpsiDariKolom($Conn, 'kas', 'rekening_bank', $DataKas['rekening_bank'] ?? ''); ?>
        </select>
        <small>Pilih bank yang ada atau ketik nama bank baru</small>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $PrefixKas; ?>NomorRekeningKas">Nomor Rekening</label>
        <input type="text" inputmode="numeric" class="form-control" name="rekening_no" id="<?php echo $PrefixKas; ?>NomorRekeningKas" maxlength="50" value="<?php echo Esc($DataKas['rekening_no'] ?? ''); ?>">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $PrefixKas; ?>AnRekeningKas">Atas Nama Rekening</label>
        <input type="text" class="form-control" name="rekening_an" id="<?php echo $PrefixKas; ?>AnRekeningKas" maxlength="255" value="<?php echo Esc($DataKas['rekening_an'] ?? ''); ?>">
        <small>Kosongkan data rekening untuk kas tunai. Jika diisi, nama bank dan nomor rekening wajib lengkap</small>
    </div>
</div>
