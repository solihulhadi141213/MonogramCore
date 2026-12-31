<?php
    // Berkas pendukung: field form kode batch untuk modal tambah dan edit.
    // Pemanggil mengisi $DataBatch dan $DataBarang saat edit; tanpa keduanya field tampil kosong.
    if (!defined('STATUS_BATCH')) {
        http_response_code(404);
        exit;
    }
    $Prefix = empty($DataBatch) ? 'Tambah' : 'Edit';
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>BarangBatch">Barang</label>
        <select class="form-control select2-form" name="id_barang" id="<?php echo $Prefix; ?>BarangBatch" data-url="_Page/Barang/PilihanBarang.php" data-placeholder="Pilih barang" required>
            <option value=""></option>
            <?php if (!empty($DataBarang)) { ?>
                <option value="<?php echo (int)$DataBarang['id_barang']; ?>" selected><?php echo Esc($DataBarang['kode_barang'] . ' - ' . $DataBarang['nama_barang']); ?></option>
            <?php } ?>
        </select>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>NoBatch">No Batch</label>
        <div class="input-group">
            <input type="text" class="form-control" name="no_batch" id="<?php echo $Prefix; ?>NoBatch" maxlength="50" value="<?php echo Esc($DataBatch['no_batch'] ?? ''); ?>" required>
            <button type="button" class="btn btn-outline-secondary tombol-kode-acak" data-target="#<?php echo $Prefix; ?>NoBatch" data-awalan="BTC-" data-panjang="8" title="Buat No Batch Acak">
                <i class="bi bi-shuffle"></i> Generate
            </button>
        </div>
        <small>Tidak boleh sama dengan batch lain pada barang yang sama</small>
    </div>
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>ExpiredDate">Expired Date</label>
        <input type="date" class="form-control" name="expired_date" id="<?php echo $Prefix; ?>ExpiredDate" min="2000-01-01" max="2099-12-31" value="<?php echo Esc($DataBatch['expired_date'] ?? ''); ?>" required>
    </div>
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>ReminderDate">Reminder Date</label>
        <input type="date" class="form-control" name="reminder_date" id="<?php echo $Prefix; ?>ReminderDate" min="2000-01-01" max="2099-12-31" value="<?php echo Esc($DataBatch['reminder_date'] ?? ''); ?>" required>
        <small>Tidak boleh melewati expired date</small>
    </div>
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>QtyBatch">QTY</label>
        <input type="number" class="form-control" name="qty_batch" id="<?php echo $Prefix; ?>QtyBatch" min="0.01" step="0.01" value="<?php echo empty($DataBatch) ? '' : (float)$DataBatch['qty_batch']; ?>" required>
        <small>Jumlah item dengan no batch yang sama. Tidak mengubah stok barang</small>
    </div>
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>StatusBatch">Status</label>
        <select class="form-control" name="status" id="<?php echo $Prefix; ?>StatusBatch" required>
            <?php foreach (STATUS_BATCH as $status) { ?>
                <option value="<?php echo $status; ?>"<?php echo ($DataBatch['status'] ?? 'Terdaftar') === $status ? ' selected' : ''; ?>><?php echo $status; ?></option>
            <?php } ?>
        </select>
    </div>
</div>
