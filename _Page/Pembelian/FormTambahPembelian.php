<?php
    // Validasi izin lalu tampilkan card informasi transaksi dan pembayaran pada halaman tambah atau edit pembelian
    $KodeIzin  = empty($_POST['id_transaksi']) ? 'Tambah Pembelian' : 'Edit Pembelian';
    $WajibCsrf = !empty($_POST['id_transaksi']);
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjangPembelian.php";

    // Mode edit: salin rincian ke draft lalu isi form dengan data tersimpan
    $Asal        = AmbilAsalPembelian($Conn);
    $Lama        = $Asal['transaksi'] ?? null;
    $DaftarBayar = [];
    $PpnPersen   = 0;
    if ($Asal !== null) {
        $id_transaksi = (int)$Lama['id_transaksi'];
        $Versi        = VersiPenjualan($Conn, $id_transaksi);
        $DaftarBayar  = AmbilPembayaranOperasional($Conn, $id_transaksi);
        $PpnPersen    = AmbilPpn($Conn, $id_transaksi)['persen'];
        try {
            UlangiSaatDeadlock($Conn, fn() => SiapkanKeranjangBeli($Conn, $SessionIdAkses, $Asal));
        } catch (Throwable $e) {
            $Conn->rollback();
            PesanErrorServer('Form edit pembelian', $e);
        }
    }
    $BanyakBayar = count($DaftarBayar) > 1;
    $Terbayar    = (int)array_sum(array_column($DaftarBayar, 'nominal'));
    $WaktuForm   = $Lama === null ? WaktuLokal('Y-m-d\TH:i') : UtcKeLokal($Lama['datetime_transaksi'], 'Y-m-d\TH:i');
    $DaftarKas   = $Conn->query("SELECT id_kas FROM kas ORDER BY id_kas ASC LIMIT 2")->fetch_all(MYSQLI_ASSOC);
?>
<input type="hidden" name="waktu_sekarang" id="WaktuSekarangPembelian" value="<?php echo $Lama === null ? 1 : 0; ?>">
<?php if ($Lama !== null) { ?>
    <input type="hidden" name="id_transaksi" id="KodeEditPembelian" value="<?php echo $id_transaksi; ?>" data-kode="<?php echo Esc($Lama['kode_transaksi']); ?>">
    <input type="hidden" name="versi" value="<?php echo $Versi; ?>">
<?php } ?>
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
    <div class="col-md-6 d-flex">
        <div class="card w-100">
            <div class="card-header mb-3">
                <b class="card-title"><i class="bi bi-info-circle"></i> Informasi Transaksi</b>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="SupplierPembelian">Supplier</label>
                    <select class="form-control select2-form" name="id_supplier" id="SupplierPembelian" data-url="_Page/Pembelian/PilihanSupplier.php" data-placeholder="Pilih supplier" required>
                        <option value=""></option>
                        <?php if ($Lama !== null) { ?>
                            <option value="<?php echo (int)$Lama['id_supplier']; ?>" selected><?php echo Esc($Lama['nama_supplier']) . (empty($Lama['id_supplier']) ? ' (data sudah dihapus)' : ''); ?></option>
                        <?php } ?>
                    </select>
                    <?php if (IjinAksesSaya($Conn, $SessionIdAkses, 'Tambah Supplier') === 'Ada') { ?>
                        <button type="button" class="btn btn-sm btn-outline-primary mt-2" data-bs-toggle="modal" data-bs-target="#ModalSupplierPembelian">
                            <i class="bi bi-plus"></i> Supplier Baru
                        </button>
                    <?php } ?>
                </div>
                <div class="mb-3">
                    <label for="FakturPembelian">Nomor Faktur Supplier (opsional)</label>
                    <input type="text" class="form-control" name="nomor_faktur" id="FakturPembelian" maxlength="100" value="<?php echo Esc((string)($Lama['nomor_faktur'] ?? '')); ?>">
                    <div class="alert alert-warning mt-2 mb-0 d-none" id="PeringatanFakturPembelian">
                        <!-- Peringatan nomor faktur ganda muncul disini -->
                    </div>
                </div>
                <!-- Tanggal dan jam digabung oleh JavaScript ke datetime_transaksi -->
                <input type="hidden" name="datetime_transaksi" id="WaktuPembelian" value="<?php echo $WaktuForm; ?>">
                <div class="row">
                    <div class="col-6 mb-3">
                        <label for="TanggalPembelian">Tanggal</label>
                        <input type="date" class="form-control bagian-waktu-pembelian" id="TanggalPembelian" value="<?php echo substr($WaktuForm, 0, 10); ?>" required>
                    </div>
                    <div class="col-6 mb-3">
                        <label for="JamPembelian">Jam</label>
                        <input type="time" class="form-control bagian-waktu-pembelian" id="JamPembelian" value="<?php echo substr($WaktuForm, 11, 5); ?>" required>
                    </div>
                    <div class="col-12 mb-3">
                        <small><?php echo $Lama === null ? 'Mengikuti waktu sekarang (' . Esc(WaktuLokal('T')) . ') selama tidak diubah' : 'Mengikuti zona waktu anda (' . Esc(WaktuLokal('T')) . ')'; ?></small>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="PpnPembelian">PPN</label>
                    <div class="input-group">
                        <input type="number" class="form-control" name="ppn_persen" id="PpnPembelian" min="0" max="100" step="0.01" value="<?php echo $PpnPersen; ?>">
                        <span class="input-group-text">%</span>
                    </div>
                    <small>Isi jika supplier memungut PPN. PPN tidak menambah harga pokok barang</small>
                </div>
                <div class="mb-3">
                    <label for="KeteranganPembelian">Keterangan (opsional)</label>
                    <textarea class="form-control" name="keterangan" id="KeteranganPembelian" rows="2" maxlength="255"><?php echo Esc((string)($Lama['keterangan'] ?? '')); ?></textarea>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 d-flex">
        <div class="card w-100">
            <div class="card-header mb-3">
                <b class="card-title"><i class="bi bi-cash-stack"></i> Pembayaran</b>
            </div>
            <div class="card-body flex-grow-1">
                <div class="row mb-2">
                    <div class="col-6">Total Rincian</div>
                    <div class="col-6 text-end total-rincian-pembelian">Rp 0</div>
                </div>
                <div class="row mb-2">
                    <div class="col-6">Nominal PPN</div>
                    <div class="col-6 text-end" id="NilaiPpnPembelian">Rp 0</div>
                </div>
                <div class="row mb-3">
                    <div class="col-6"><b>Total Tagihan</b></div>
                    <div class="col-6 text-end"><b class="fs-5" id="TotalTagihanPembelian">Rp 0</b></div>
                </div>
                <?php if ($BanyakBayar) { ?>
                <div class="row mb-2" id="TerbayarPembelian" data-nominal="<?php echo $Terbayar; ?>">
                    <div class="col-6">Sudah Dibayar</div>
                    <div class="col-6 text-end"><?php echo TampilJumlahKas($Terbayar); ?></div>
                </div>
                <div class="alert alert-info"><small>Pembelian ini memiliki <?php echo count($DaftarBayar); ?> pembayaran. Ubah pembayarannya melalui menu Pembayaran pada daftar pembelian.</small></div>
                <?php } else { ?>
                <div class="row mb-3">
                    <div class="col-4">
                        <label for="CashPembelian" class="col-form-label">Cash</label>
                    </div>
                    <div class="col-8">
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" inputmode="numeric" class="form-control text-end input-rupiah" name="cash" id="CashPembelian" maxlength="17" placeholder="0" value="<?php echo (int)($Lama['cash'] ?? 0) > 0 ? RupiahUntukInput($Lama['cash']) : ''; ?>">
                            <button type="button" class="btn btn-outline-primary" id="UangPasPembelian">Lunas</button>
                        </div>
                        <small>Kosongkan jika seluruhnya menjadi utang</small>
                    </div>
                </div>
                <?php } ?>
                <div class="row mb-3">
                    <div class="col-6"><b id="LabelKembalianPembelian">Kembalian</b></div>
                    <div class="col-6 text-end"><b class="fs-5" id="KembalianPembelian">Rp 0</b></div>
                </div>
                <?php if (!$BanyakBayar) { ?>
                <div class="row bagian-bayar-pembelian">
                    <div class="col-md-6 mb-3">
                        <label for="MetodePembelian">Metode Pembayaran</label>
                        <select class="form-control" name="metode" id="MetodePembelian" required>
                            <?php foreach (DaftarMetode($Conn) as $metode) { ?>
                                <option value="<?php echo Esc($metode); ?>"<?php echo $metode === ($DaftarBayar[0]['metode'] ?? '') ? ' selected' : ''; ?>><?php echo Esc($metode); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="KasPembelian">Keluar dari Kas</label>
                        <select class="form-control" name="id_kas" id="KasPembelian" required>
                            <?php echo OpsiKas($Conn, count($DaftarKas) === 1 ? (int)$DaftarKas[0]['id_kas'] : (int)($DaftarBayar[0]['id_kas'] ?? 0)); ?>
                        </select>
                    </div>
                </div>
                <?php } ?>
                <div class="row bagian-tempo-pembelian d-none">
                    <div class="col-md-6 mb-3">
                        <label for="TempoPembelian">Tanggal Tempo</label>
                        <input type="date" class="form-control" name="tanggal_tempo" id="TempoPembelian" min="<?php echo $Lama === null ? WaktuLokal('Y-m-d') : UtcKeLokal($Lama['datetime_transaksi'], 'Y-m-d'); ?>" value="<?php echo Esc((string)($Lama['tanggal_tempo'] ?? '')); ?>" required disabled>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="PeringatanPembelian">Tanggal Peringatan</label>
                        <input type="date" class="form-control" name="tanggal_peringatan" id="PeringatanPembelian" max="<?php echo Esc((string)($Lama['tanggal_tempo'] ?? '')); ?>" value="<?php echo Esc((string)($Lama['tanggal_peringatan'] ?? '')); ?>" required disabled>
                    </div>
                </div>
                <div id="NotifikasiTambahPembelian">
                    <!-- Notifikasi proses muncul disini -->
                </div>
            </div>
            <div class="card-footer">
                <div class="row g-2">
                    <div class="col-6">
                        <button type="submit" class="btn btn-md btn-primary w-100" id="SimpanPembelian" disabled>
                            <i class="bi bi-save"></i> Simpan
                        </button>
                    </div>
                    <div class="col-6">
                        <button type="button" class="btn btn-md btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#ModalResetPembelian">
                            <i class="bi bi-arrow-counterclockwise"></i> Reset
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
