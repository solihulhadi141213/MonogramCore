<?php
    // Berkas pendukung: field form sesi stok opname untuk modal tambah dan edit.
    // Pemanggil mengisi $DataSesi saat edit dan $BolehSelesai jika pengguna boleh menyelesaikan sesi.
    if (!defined('STATUS_SESI')) {
        http_response_code(404);
        exit;
    }
    $Prefix = empty($DataSesi) ? 'Tambah' : 'Edit';
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>TanggalSesi">Tanggal</label>
        <input type="date" class="form-control" name="tanggal" id="<?php echo $Prefix; ?>TanggalSesi" min="2000-01-01" max="2099-12-31" value="<?php echo Esc($DataSesi['tanggal'] ?? WaktuLokal('Y-m-d')); ?>" required>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>StatusSesi">Status</label>
        <select class="form-control" name="status" id="<?php echo $Prefix; ?>StatusSesi" required>
            <option value="0" selected><?php echo STATUS_SESI[0]; ?></option>
            <?php if (!empty($BolehSelesai)) { ?>
                <option value="1"><?php echo STATUS_SESI[1]; ?></option>
            <?php } ?>
        </select>
        <?php if (!empty($BolehSelesai)) { ?>
            <small>
                <?php echo FormatAngka($DataSesi['jumlah_item']); ?> barang sudah dihitung dan <?php echo FormatAngka(JumlahBelumDihitung($Conn, $DataSesi['id_stok_opename'])); ?> barang belum.
                Sesi yang sudah Selesai terkunci dan tidak dapat diubah lagi.
            </small>
        <?php } ?>
    </div>
</div>
