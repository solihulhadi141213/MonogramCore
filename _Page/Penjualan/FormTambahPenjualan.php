<?php
    // Validasi izin lalu tampilkan isian pembayaran pada halaman tambah penjualan
    $KodeIzin = 'Tambah Penjualan';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjang.php";
    $Ppn       = PengaturanPpn($Conn);
    $DaftarKas = $Conn->query("SELECT id_kas FROM kas ORDER BY id_kas ASC LIMIT 2")->fetch_all(MYSQLI_ASSOC);
?>
<input type="hidden" name="waktu_sekarang" id="WaktuSekarangPenjualan" value="1">
<input type="hidden" name="jumlah_tampil" id="JumlahTampilPenjualan" value="0">
<?php if ($Conn->query("SELECT 1 FROM stok_opename WHERE status = 0 LIMIT 1")->num_rows > 0) { ?>
    <div class="alert alert-warning">
        <small>Sesi stok opname sedang berjalan. Barang yang terjual sebelum hasil hitungnya disimpan dapat membuat hasil opname tidak sesuai.</small>
    </div>
<?php } ?>
<?php if (empty($DaftarKas)) { ?>
    <div class="alert alert-warning"><small>Belum ada data kas. Tambahkan dulu melalui menu Kas agar pembayaran dapat dicatat.</small></div>
<?php } ?>
<div class="row">
    <div class="col-md-6">
        <div class="mb-3">
            <label for="MemberPenjualan">Member (opsional)</label>
            <select class="form-control select2-form" name="id_anggota" id="MemberPenjualan" data-url="_Page/Penjualan/PilihanMember.php" data-placeholder="Pembeli umum" data-allow-clear="true">
                <option value=""></option>
            </select>
        </div>
        <div class="mb-3">
            <label for="WaktuPenjualan">Tanggal dan Jam Transaksi</label>
            <input type="datetime-local" class="form-control" name="datetime_transaksi" id="WaktuPenjualan" value="<?php echo WaktuLokal('Y-m-d\TH:i'); ?>" required>
            <small>Mengikuti waktu sekarang (<?php echo Esc(WaktuLokal('T')); ?>) selama tidak diubah</small>
        </div>
        <div class="mb-3">
            <label for="PpnPenjualan">PPN</label>
            <div class="input-group">
                <input type="number" class="form-control" name="ppn_persen" id="PpnPenjualan" min="0" max="100" step="0.01" value="<?php echo $Ppn['aktif'] ? $Ppn['persen'] : 0; ?>">
                <span class="input-group-text">%</span>
            </div>
        </div>
        <div class="mb-3">
            <label for="KeteranganPenjualan">Keterangan (opsional)</label>
            <textarea class="form-control" name="keterangan" id="KeteranganPenjualan" rows="2" maxlength="255"></textarea>
        </div>
    </div>
    <div class="col-md-6">
        <div class="row mb-2">
            <div class="col-6">Total Rincian</div>
            <div class="col-6 text-end" id="TotalRincianPenjualan">Rp 0</div>
        </div>
        <div class="row mb-2">
            <div class="col-6">PPN</div>
            <div class="col-6 text-end" id="NilaiPpnPenjualan">Rp 0</div>
        </div>
        <div class="row mb-3">
            <div class="col-6"><b>Total Tagihan</b></div>
            <div class="col-6 text-end"><b class="fs-5" id="TotalTagihanPenjualan">Rp 0</b></div>
        </div>
        <div class="mb-3">
            <label for="CashPenjualan">Cash</label>
            <div class="input-group">
                <span class="input-group-text">Rp</span>
                <input type="text" inputmode="numeric" class="form-control input-rupiah" name="cash" id="CashPenjualan" maxlength="17" placeholder="0">
            </div>
            <div class="d-flex flex-wrap gap-1 mt-2">
                <button type="button" class="btn btn-sm btn-outline-primary cash-cepat" data-nominal="pas">Uang Pas</button>
                <?php foreach ([20000, 50000, 100000] as $nominal) { ?>
                    <button type="button" class="btn btn-sm btn-outline-secondary cash-cepat" data-nominal="<?php echo $nominal; ?>"><?php echo RupiahUntukInput($nominal); ?></button>
                <?php } ?>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-6"><b id="LabelKembalianPenjualan">Kembalian</b></div>
            <div class="col-6 text-end"><b class="fs-5" id="KembalianPenjualan">Rp 0</b></div>
        </div>
        <div class="row bagian-bayar-penjualan">
            <div class="col-md-6 mb-3">
                <label for="MetodePenjualan">Metode Pembayaran</label>
                <select class="form-control" name="metode" id="MetodePenjualan" required>
                    <?php foreach (DaftarMetode($Conn) as $metode) { ?>
                        <option value="<?php echo Esc($metode); ?>"><?php echo Esc($metode); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label for="KasPenjualan">Kas</label>
                <select class="form-control" name="id_kas" id="KasPenjualan" required>
                    <?php echo OpsiKas($Conn, count($DaftarKas) === 1 ? (int)$DaftarKas[0]['id_kas'] : 0); ?>
                </select>
            </div>
        </div>
        <div class="bagian-tempo-penjualan d-none">
            <div class="alert alert-info butuh-member"><small>Pembayaran kurang dari total tagihan. Piutang hanya untuk member, pilih member terlebih dahulu.</small></div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="TempoPenjualan">Tanggal Tempo</label>
                    <input type="date" class="form-control" name="tanggal_tempo" id="TempoPenjualan" min="<?php echo WaktuLokal('Y-m-d'); ?>" required disabled>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="PeringatanPenjualan">Tanggal Peringatan</label>
                    <input type="date" class="form-control" name="tanggal_peringatan" id="PeringatanPenjualan" required disabled>
                </div>
            </div>
        </div>
    </div>
</div>
