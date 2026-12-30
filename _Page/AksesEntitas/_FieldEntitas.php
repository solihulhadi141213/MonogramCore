<?php
    // Berkas pendukung: field form level akses untuk modal tambah dan edit.
    // Pemanggil mengisi $DataEntitas saat edit; tanpa $DataEntitas field tampil kosong.
    if (!function_exists('TokenCsrf')) {
        http_response_code(404);
        exit;
    }
    $PrefixEntitas = empty($DataEntitas) ? 'Tambah' : 'Edit';
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $PrefixEntitas; ?>NamaLevel">Nama Level</label>
        <input type="text" class="form-control" name="akses" id="<?php echo $PrefixEntitas; ?>NamaLevel" maxlength="50" value="<?php echo Esc($DataEntitas['akses'] ?? ''); ?>" required>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $PrefixEntitas; ?>KeteranganLevel">Keterangan</label>
        <textarea class="form-control" name="keterangan" id="<?php echo $PrefixEntitas; ?>KeteranganLevel" maxlength="500" required><?php echo Esc($DataEntitas['keterangan'] ?? ''); ?></textarea>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <?php
            // Fitur bawaan hanya dapat diatur oleh pengguna yang berizin
            if (IjinAksesSaya($Conn, $SessionIdAkses, 'Default Fitur Entitas Akses') === 'Ada') {
                echo '<label>Fitur Bawaan</label>';
                echo '<div class="alert alert-info mb-2"><small>Fitur bawaan diberikan saat akun dibuat atau levelnya diganti. Izin akun yang sudah ada tidak ikut berubah.</small></div>';
                TampilDaftarFiturGulir($Conn, empty($DataEntitas) ? [] : FiturEntitas($Conn, $DataEntitas['uuid_akses_entitas']), $PrefixEntitas);
            } else {
                echo '<div class="alert alert-info mb-0"><small>Anda tidak memiliki izin mengatur fitur bawaan level akses.</small></div>';
            }
        ?>
    </div>
</div>
