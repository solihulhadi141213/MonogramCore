<?php
    // Validasi izin lalu tampilkan form PPN bawaan
    $KodeIzin = 'Pengaturan Penjualan';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    $Ppn = PengaturanPpn($Conn);
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="StatusPpn">PPN Bawaan</label>
        <select name="ppn" id="StatusPpn" class="form-control" required>
            <?php foreach (['Tidak Aktif', 'Aktif'] as $status) { ?>
                <option value="<?php echo $status; ?>"<?php echo ($status === 'Aktif') === $Ppn['aktif'] ? ' selected' : ''; ?>><?php echo $status; ?></option>
            <?php } ?>
        </select>
        <small>Jika aktif, persen PPN terisi otomatis pada transaksi penjualan baru dan masih dapat diubah.</small>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="PersenPpn">Tarif PPN</label>
        <div class="input-group">
            <input type="number" class="form-control" name="ppn_set_persen" id="PersenPpn" min="0" max="100" step="1" value="<?php echo $Ppn['persen']; ?>" required>
            <span class="input-group-text">%</span>
        </div>
        <small>Transaksi yang sudah tersimpan tidak berubah.</small>
    </div>
</div>
