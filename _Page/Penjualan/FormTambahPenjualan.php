<?php
    // Validasi izin lalu tampilkan card informasi transaksi dan pembayaran pada halaman tambah atau edit penjualan
    $KodeIzin = empty($_POST['id_transaksi']) ? 'Tambah Penjualan' : 'Edit Penjualan';
    $WajibCsrf = !empty($_POST['id_transaksi']);
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjang.php";
    $Ppn       = PengaturanPpn($Conn);
    $PpnPersen = $Ppn['aktif'] ? $Ppn['persen'] : 0;

    // Mode edit: salin rincian ke draft lalu isi form dengan data tersimpan
    $Asal        = AmbilAsalPenjualan($Conn);
    $Lama        = $Asal['transaksi'] ?? null;
    $DaftarBayar = [];
    if ($Asal !== null) {
        $id_transaksi = (int)$Lama['id_transaksi'];
        $Versi        = VersiPenjualan($Conn, $id_transaksi);
        $DaftarBayar  = AmbilPembayaranOperasional($Conn, $id_transaksi);
        $PpnPersen    = AmbilPpn($Conn, $id_transaksi)['persen'];
        try {
            UlangiSaatDeadlock($Conn, fn() => SiapkanKeranjangEdit($Conn, $SessionIdAkses, $Asal));
        } catch (Throwable $e) {
            $Conn->rollback();
            PesanErrorServer('Form edit penjualan', $e);
        }
    }
    $BanyakBayar = count($DaftarBayar) > 1;
    $Terbayar    = (int)array_sum(array_column($DaftarBayar, 'nominal'));
    $WaktuForm   = $Lama === null ? WaktuLokal('Y-m-d\TH:i') : UtcKeLokal($Lama['datetime_transaksi'], 'Y-m-d\TH:i');
    $DaftarKas   = $Conn->query("SELECT id_kas FROM kas ORDER BY id_kas ASC LIMIT 2")->fetch_all(MYSQLI_ASSOC);
?>
<input type="hidden" name="waktu_sekarang" id="WaktuSekarangPenjualan" value="<?php echo $Lama === null ? 1 : 0; ?>">
<?php if ($Lama !== null) { ?>
    <input type="hidden" name="id_transaksi" id="KodeEditPenjualan" value="<?php echo $id_transaksi; ?>" data-kode="<?php echo Esc($Lama['kode_transaksi']); ?>">
    <input type="hidden" name="versi" value="<?php echo $Versi; ?>">
    <input type="hidden" name="persetujuan" value="">
<?php } ?>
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
    <div class="col-md-6 d-flex">
        <div class="card w-100">
            <div class="card-header mb-3">
                <b class="card-title"><i class="bi bi-info-circle"></i> Informasi Transaksi</b>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="MemberPenjualan">Member (opsional)</label>
                    <select class="form-control select2-form" name="id_anggota" id="MemberPenjualan" data-url="_Page/Penjualan/PilihanMember.php" data-placeholder="Pembeli umum" data-allow-clear="true">
                        <option value=""></option>
                        <?php if ($Lama !== null && trim((string)$Lama['nama_anggota']) !== '') { ?>
                            <option value="<?php echo (int)$Lama['id_anggota']; ?>" selected><?php echo Esc($Lama['nama_anggota']) . (empty($Lama['id_anggota']) ? ' (data sudah dihapus)' : ''); ?></option>
                        <?php } ?>
                    </select>
                </div>
                <!-- Tanggal dan jam digabung oleh JavaScript ke datetime_transaksi -->
                <input type="hidden" name="datetime_transaksi" id="WaktuPenjualan" value="<?php echo $WaktuForm; ?>">
                <div class="row">
                    <div class="col-6 mb-3">
                        <label for="TanggalPenjualan">Tanggal</label>
                        <input type="date" class="form-control bagian-waktu-penjualan" id="TanggalPenjualan" value="<?php echo substr($WaktuForm, 0, 10); ?>" required>
                    </div>
                    <div class="col-6 mb-3">
                        <label for="JamPenjualan">Jam</label>
                        <input type="time" class="form-control bagian-waktu-penjualan" id="JamPenjualan" value="<?php echo substr($WaktuForm, 11, 5); ?>" required>
                    </div>
                    <div class="col-12 mb-3">
                        <small><?php echo $Lama === null ? 'Mengikuti waktu sekarang (' . Esc(WaktuLokal('T')) . ') selama tidak diubah' : 'Mengikuti zona waktu anda (' . Esc(WaktuLokal('T')) . ')'; ?></small>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="PpnPenjualan">PPN</label>
                    <div class="input-group">
                        <input type="number" class="form-control" name="ppn_persen" id="PpnPenjualan" min="0" max="100" step="0.01" value="<?php echo $PpnPersen; ?>">
                        <span class="input-group-text">%</span>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="KeteranganPenjualan">Keterangan (opsional)</label>
                    <textarea class="form-control" name="keterangan" id="KeteranganPenjualan" rows="2" maxlength="255"><?php echo Esc((string)($Lama['keterangan'] ?? '')); ?></textarea>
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
                    <div class="col-6 text-end total-rincian-penjualan">Rp 0</div>
                </div>
                <div class="row mb-2">
                    <div class="col-6">Nominal PPN</div>
                    <div class="col-6 text-end" id="NilaiPpnPenjualan">Rp 0</div>
                </div>
                <div class="row mb-3">
                    <div class="col-6"><b>Total Tagihan</b></div>
                    <div class="col-6 text-end"><b class="fs-5" id="TotalTagihanPenjualan">Rp 0</b></div>
                </div>
                <?php if ($BanyakBayar) { ?>
                <div class="row mb-2" id="TerbayarPenjualan" data-nominal="<?php echo $Terbayar; ?>">
                    <div class="col-6">Sudah Dibayar</div>
                    <div class="col-6 text-end"><?php echo TampilJumlahKas($Terbayar); ?></div>
                </div>
                <div class="alert alert-info"><small>Penjualan ini memiliki <?php echo count($DaftarBayar); ?> pembayaran. Ubah pembayarannya melalui menu Pembayaran pada daftar penjualan.</small></div>
                <?php } else { ?>
                <div class="row mb-3">
                    <div class="col-4">
                        <label for="CashPenjualan" class="col-form-label">Cash</label>
                    </div>
                    <div class="col-8">
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" inputmode="numeric" class="form-control text-end input-rupiah" name="cash" id="CashPenjualan" maxlength="17" placeholder="0" value="<?php echo (int)($Lama['cash'] ?? 0) > 0 ? RupiahUntukInput($Lama['cash']) : ''; ?>">
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="d-flex flex-wrap justify-content-end gap-1 mt-2">
                            <button type="button" class="btn btn-sm btn-outline-primary cash-cepat" data-nominal="pas">Uang Pas</button>
                            <?php foreach ([20000, 50000, 100000] as $nominal) { ?>
                                <button type="button" class="btn btn-sm btn-outline-secondary cash-cepat" data-nominal="<?php echo $nominal; ?>"><?php echo RupiahUntukInput($nominal); ?></button>
                            <?php } ?>
                        </div>
                    </div>
                </div>
                <?php } ?>
                <div class="row mb-3">
                    <div class="col-6"><b id="LabelKembalianPenjualan">Kembalian</b></div>
                    <div class="col-6 text-end"><b class="fs-5" id="KembalianPenjualan">Rp 0</b></div>
                </div>
                <?php if (!$BanyakBayar) { ?>
                <div class="row bagian-bayar-penjualan">
                    <div class="col-md-6 mb-3">
                        <label for="MetodePenjualan">Metode Pembayaran</label>
                        <select class="form-control" name="metode" id="MetodePenjualan" required>
                            <?php foreach (DaftarMetode($Conn) as $metode) { ?>
                                <option value="<?php echo Esc($metode); ?>"<?php echo $metode === ($DaftarBayar[0]['metode'] ?? '') ? ' selected' : ''; ?>><?php echo Esc($metode); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="KasPenjualan">Kas</label>
                        <select class="form-control" name="id_kas" id="KasPenjualan" required>
                            <?php echo OpsiKas($Conn, count($DaftarKas) === 1 ? (int)$DaftarKas[0]['id_kas'] : (int)($DaftarBayar[0]['id_kas'] ?? 0)); ?>
                        </select>
                    </div>
                </div>
                <?php } ?>
                <div class="bagian-tempo-penjualan d-none">
                    <div class="alert alert-info butuh-member"><small>Pembayaran kurang dari total tagihan. Piutang hanya untuk member, pilih member terlebih dahulu.</small></div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="TempoPenjualan">Tanggal Tempo</label>
                            <input type="date" class="form-control" name="tanggal_tempo" id="TempoPenjualan" min="<?php echo $Lama === null ? WaktuLokal('Y-m-d') : UtcKeLokal($Lama['datetime_transaksi'], 'Y-m-d'); ?>" value="<?php echo Esc((string)($Lama['tanggal_tempo'] ?? '')); ?>" required disabled>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="PeringatanPenjualan">Tanggal Peringatan</label>
                            <input type="date" class="form-control" name="tanggal_peringatan" id="PeringatanPenjualan" max="<?php echo Esc((string)($Lama['tanggal_tempo'] ?? '')); ?>" value="<?php echo Esc((string)($Lama['tanggal_peringatan'] ?? '')); ?>" required disabled>
                        </div>
                    </div>
                </div>
                <div id="NotifikasiTambahPenjualan">
                    <!-- Notifikasi proses muncul disini -->
                </div>
            </div>
            <div class="card-footer">
                <div class="row g-2">
                    <div class="col-6">
                        <button type="submit" class="btn btn-md btn-primary w-100" id="SimpanPenjualan" disabled>
                            <i class="bi bi-save"></i> Simpan
                        </button>
                    </div>
                    <div class="col-6">
                        <button type="button" class="btn btn-md btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#ModalResetPenjualan">
                            <i class="bi bi-arrow-counterclockwise"></i> Reset
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
