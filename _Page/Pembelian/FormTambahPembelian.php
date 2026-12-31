<?php
    // Validasi izin lalu tampilkan isian supplier dan pembayaran pada halaman tambah pembelian
    $KodeIzin = 'Tambah Pembelian';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjangPembelian.php";
    $DaftarKas = $Conn->query("SELECT id_kas FROM kas ORDER BY id_kas ASC LIMIT 2")->fetch_all(MYSQLI_ASSOC);
?>
<input type="hidden" name="waktu_sekarang" id="WaktuSekarangPembelian" value="1">
<input type="hidden" name="jumlah_tampil" id="JumlahTampilPembelian" value="0">
<?php if ($Conn->query("SELECT 1 FROM stok_opename WHERE status = 0 LIMIT 1")->num_rows > 0) { ?>
    <div class="alert alert-warning">
        <small>Sesi stok opname sedang berjalan. Barang yang masuk sebelum hasil hitungnya disimpan dapat membuat hasil opname tidak sesuai.</small>
    </div>
<?php } ?>
<?php if (empty($DaftarKas)) { ?>
    <div class="alert alert-warning"><small>Belum ada data kas. Tambahkan dulu melalui menu Kas agar pembayaran dapat dicatat.</small></div>
<?php } ?>
<div class="row">
    <div class="col-md-6">
        <div class="mb-3">
            <label for="SupplierPembelian">Supplier</label>
            <select class="form-control select2-form" name="id_supplier" id="SupplierPembelian" data-url="_Page/Pembelian/PilihanSupplier.php" data-placeholder="Pilih supplier" required>
                <option value=""></option>
            </select>
            <?php if (IjinAksesSaya($Conn, $SessionIdAkses, 'Tambah Supplier') === 'Ada') { ?>
                <button type="button" class="btn btn-sm btn-outline-primary mt-2" data-bs-toggle="modal" data-bs-target="#ModalSupplierPembelian">
                    <i class="bi bi-plus"></i> Supplier Baru
                </button>
            <?php } ?>
        </div>
        <div class="mb-3">
            <label for="FakturPembelian">Nomor Faktur Supplier (opsional)</label>
            <input type="text" class="form-control" name="nomor_faktur" id="FakturPembelian" maxlength="100">
            <div class="alert alert-warning mt-2 mb-0 d-none" id="PeringatanFakturPembelian">
                <!-- Peringatan nomor faktur ganda muncul disini -->
            </div>
        </div>
        <div class="mb-3">
            <label for="WaktuPembelian">Tanggal dan Jam Transaksi</label>
            <input type="datetime-local" class="form-control" name="datetime_transaksi" id="WaktuPembelian" value="<?php echo WaktuLokal('Y-m-d\TH:i'); ?>" required>
            <small>Mengikuti waktu sekarang (<?php echo Esc(WaktuLokal('T')); ?>) selama tidak diubah</small>
        </div>
        <div class="mb-3">
            <label for="PpnPembelian">PPN</label>
            <div class="input-group">
                <input type="number" class="form-control" name="ppn_persen" id="PpnPembelian" min="0" max="100" step="0.01" value="0">
                <span class="input-group-text">%</span>
            </div>
            <small>Isi jika supplier memungut PPN. PPN tidak menambah harga pokok barang</small>
        </div>
        <div class="mb-3">
            <label for="KeteranganPembelian">Keterangan (opsional)</label>
            <textarea class="form-control" name="keterangan" id="KeteranganPembelian" rows="2" maxlength="255"></textarea>
        </div>
    </div>
    <div class="col-md-6">
        <div class="row mb-2">
            <div class="col-6">Total Rincian</div>
            <div class="col-6 text-end" id="TotalRincianPembelian">Rp 0</div>
        </div>
        <div class="row mb-2">
            <div class="col-6">PPN</div>
            <div class="col-6 text-end" id="NilaiPpnPembelian">Rp 0</div>
        </div>
        <div class="row mb-3">
            <div class="col-6"><b>Total Tagihan</b></div>
            <div class="col-6 text-end"><b class="fs-5" id="TotalTagihanPembelian">Rp 0</b></div>
        </div>
        <div class="mb-3">
            <label for="CashPembelian">Uang yang Dibayarkan</label>
            <div class="input-group">
                <span class="input-group-text">Rp</span>
                <input type="text" inputmode="numeric" class="form-control input-rupiah" name="cash" id="CashPembelian" maxlength="17" placeholder="0">
                <button type="button" class="btn btn-outline-primary" id="UangPasPembelian">Lunas</button>
            </div>
            <small>Kosongkan jika seluruhnya menjadi utang</small>
        </div>
        <div class="row mb-3">
            <div class="col-6"><b id="LabelKembalianPembelian">Kembalian</b></div>
            <div class="col-6 text-end"><b class="fs-5" id="KembalianPembelian">Rp 0</b></div>
        </div>
        <div class="row bagian-bayar-pembelian">
            <div class="col-md-6 mb-3">
                <label for="MetodePembelian">Metode Pembayaran</label>
                <select class="form-control" name="metode" id="MetodePembelian" required>
                    <?php foreach (DaftarMetode($Conn) as $metode) { ?>
                        <option value="<?php echo Esc($metode); ?>"><?php echo Esc($metode); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label for="KasPembelian">Keluar dari Kas</label>
                <select class="form-control" name="id_kas" id="KasPembelian" required>
                    <?php echo OpsiKas($Conn, count($DaftarKas) === 1 ? (int)$DaftarKas[0]['id_kas'] : 0); ?>
                </select>
            </div>
        </div>
        <div class="row bagian-tempo-pembelian d-none">
            <div class="col-md-6 mb-3">
                <label for="TempoPembelian">Tanggal Tempo</label>
                <input type="date" class="form-control" name="tanggal_tempo" id="TempoPembelian" min="<?php echo WaktuLokal('Y-m-d'); ?>" required disabled>
            </div>
            <div class="col-md-6 mb-3">
                <label for="PeringatanPembelian">Tanggal Peringatan</label>
                <input type="date" class="form-control" name="tanggal_peringatan" id="PeringatanPembelian" required disabled>
            </div>
        </div>
    </div>
</div>
