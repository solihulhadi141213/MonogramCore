<?php
    // Modal hanya disiapkan untuk pengguna yang boleh membuka halaman ini
    include_once "_Page/Akses/_FungsiAkses.php";
    include_once "_Page/TransaksiOperasional/_FungsiTransaksiOperasional.php";
    $csrfToken = TokenCsrf();
    $Ijin = [];
    foreach (['daftar' => 'Daftar Transaksi Operasional', 'detail' => 'Detail Transaksi Operasional', 'tambah' => 'Tambah Transaksi Operasional', 'edit' => 'Edit Transaksi Operasional', 'hapus' => 'Hapus Transaksi Operasional', 'export' => 'Export Transaksi Operasional', 'biaya' => 'Detail Biaya Operasional', 'bayar' => 'Pembayaran Transaksi Operasional'] as $kunci => $kode) {
        $Ijin[$kunci] = IjinAksesSaya($Conn, $SessionIdAkses, $kode) === 'Ada';
    }
    if ($Ijin['daftar']) {
?>
<!-- Modal batas, urutan, dan kata kunci daftar. -->
<div class="modal fade" id="ModalFilter" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesFilter" autocomplete="off">
                <input type="hidden" name="page" id="page" value="1">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-funnel"></i> Filter Transaksi Operasional</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="batas">Batas/Limit</label>
                            <select name="batas" id="batas" class="form-control">
                                <?php foreach ([10, 25, 50, 100, 250, 500] as $batas) { ?>
                                    <option value="<?php echo $batas; ?>"><?php echo $batas; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="OrderBy">Mode Urutan</label>
                            <select name="OrderBy" id="OrderBy" class="form-control">
                                <option value="datetime_transaksi">Tanggal</option>
                                <option value="kode_transaksi">Kode</option>
                                <option value="nama_biaya_operasional">Biaya Operasional</option>
                                <option value="nama_supplier">Supplier/Vendor</option>
                                <option value="jumlah">Nominal</option>
                                <option value="selisih">Sisa Utang</option>
                                <option value="tanggal_tempo">Tanggal Tempo</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="ShortBy">Tipe Urutan</label>
                            <select name="ShortBy" id="ShortBy" class="form-control">
                                <option value="DESC">Z To A</option>
                                <option value="ASC">A To Z</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="id_biaya_operasional">Biaya Operasional</label>
                            <select name="id_biaya_operasional" id="id_biaya_operasional" class="form-control">
                                <option value="">Tampilkan Semua</option>
                                <?php foreach ($Conn->query("SELECT id_biaya_operasional, nama_biaya_operasional FROM biaya_operasional ORDER BY nama_biaya_operasional ASC") as $biaya) { ?>
                                    <option value="<?php echo (int)$biaya['id_biaya_operasional']; ?>"><?php echo Esc($biaya['nama_biaya_operasional']); ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="status">Status</label>
                            <select name="status" id="status" class="form-control">
                                <option value="">Tampilkan Semua</option>
                                <?php foreach (STATUS_OPERASIONAL as $nilai => $label) { ?>
                                    <option value="<?php echo $nilai; ?>"><?php echo $label; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="dari">Dari Tanggal</label>
                            <input type="date" name="dari" id="dari" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="sampai">Sampai Tanggal</label>
                            <input type="date" name="sampai" id="sampai" class="form-control">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="keyword">Kata Kunci</label>
                            <input type="text" name="keyword" id="keyword" class="form-control" placeholder="Kode, biaya operasional, atau supplier">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> Filter
                    </button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($Ijin['export']) { ?>
<!-- Modal export daftar transaksi ke Excel. -->
<div class="modal fade" id="ModalExportTransaksiOperasional" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/TransaksiOperasional/ProsesExportTransaksiOperasional.php" method="POST" target="_blank" id="ProsesExportTransaksiOperasional">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-cloud-arrow-down"></i> Export Transaksi Operasional</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="FormExportTransaksiOperasional">
                    <!-- Isi modal dimuat melalui AJAX -->
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check"></i> Mulai Export
                    </button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php } ?>

<?php foreach (['detail' => ['ModalDetailTransaksiOperasional', 'FormDetailTransaksiOperasional', 'Detail Transaksi Operasional', 'modal-lg'], 'biaya' => ['ModalDetailBiayaOperasional', 'FormDetailBiayaOperasional', 'Detail Biaya Operasional', 'modal-md'], 'bayar' => ['ModalPembayaranOperasional', 'FormPembayaranOperasional', 'Pembayaran Transaksi Operasional', 'modal-lg']] as $kunci => [$idModal, $idIsi, $judul, $ukuran]) { ?>
<?php if ($Ijin[$kunci]) { ?>
<!-- Modal detail transaksi, detail biaya operasional, dan daftar pembayaran. -->
<div class="modal fade" id="<?php echo $idModal; ?>" tabindex="-1">
    <div class="modal-dialog <?php echo $ukuran; ?>">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark"><i class="bi <?php echo $kunci === 'bayar' ? 'bi-cash-stack' : 'bi-info-circle'; ?>"></i> <?php echo $judul; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="<?php echo $idIsi; ?>">
                <!-- Isi modal dimuat melalui AJAX -->
            </div>
            <div class="modal-footer">
                <?php if ($kunci === 'detail') { ?>
                <button type="submit" class="btn btn-primary" form="CetakTransaksiOperasional">
                    <i class="bi bi-printer"></i> Cetak
                </button>
                <?php } ?>
                <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>
<?php } ?>
<?php } ?>

<?php foreach (['Tambah' => ['bi-plus', 'modal-xl', 'btn-primary', 'bi-save', 'Simpan'], 'Edit' => ['bi-pencil', 'modal-xl', 'btn-primary', 'bi-save', 'Simpan'], 'Hapus' => ['bi-trash', 'modal-md', 'btn-danger', 'bi-trash', 'Ya, Hapus']] as $aksi => [$ikon, $ukuran, $kelas, $ikonTombol, $label]) { ?>
<?php if ($Ijin[strtolower($aksi)]) { ?>
<!-- Modal tambah, edit, dan hapus transaksi operasional. -->
<div class="modal fade" id="Modal<?php echo $aksi; ?>TransaksiOperasional" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog <?php echo $ukuran; ?>">
        <div class="modal-content">
            <form action="javascript:void(0);" id="Proses<?php echo $aksi; ?>TransaksiOperasional" class="form-operasional" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi <?php echo $ikon; ?>"></i> <?php echo $aksi; ?> Transaksi Operasional</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="Form<?php echo $aksi; ?>TransaksiOperasional">
                        <!-- Isi form dimuat melalui AJAX saat modal dibuka -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="Notifikasi<?php echo $aksi; ?>TransaksiOperasional">
                            <!-- Notifikasi proses muncul disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn <?php echo $kelas; ?>">
                        <i class="bi <?php echo $ikonTombol; ?>"></i> <?php echo $label; ?>
                    </button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php } ?>
<?php } ?>

<?php if ($Ijin['tambah'] || $Ijin['edit']) { ?>
<!-- Sub modal rincian, dibuka di atas modal transaksi. -->
<div class="modal fade sub-modal" id="ModalRincianOperasional" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="FormRincianOperasional" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-list-ul"></i> <span class="judul-rincian">Tambah Rincian</span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="RincianKeterangan">Keterangan Rincian</label>
                            <select class="form-control select2-form" id="RincianKeterangan" data-url="_Page/TransaksiOperasional/PilihanOperasional.php?jenis=rincian" data-placeholder="Pilih atau ketik rincian baru" data-tags="true" data-maximum-input-length="255" required>
                                <option value=""></option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-7 mb-3">
                            <label for="RincianHarga">Harga</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" inputmode="numeric" class="form-control input-rupiah" id="RincianHarga" maxlength="17" required>
                            </div>
                        </div>
                        <div class="col-md-5 mb-3">
                            <label for="RincianQty">QTY</label>
                            <input type="number" class="form-control" id="RincianQty" min="0.01" step="0.01" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">Subtotal</div>
                        <div class="col-6 text-end" id="RincianSubtotal">Rp 0</div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="RincianDiskon">Diskon (opsional)</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" inputmode="numeric" class="form-control input-rupiah" id="RincianDiskon" maxlength="17">
                            </div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6"><b>Total</b></div>
                        <div class="col-6 text-end"><b id="RincianTotal">Rp 0</b></div>
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiRincianOperasional">
                            <!-- Notifikasi rincian muncul disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check"></i> <span class="tombol-rincian">Tambahkan</span>
                    </button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php } ?>

<?php if ($Ijin['bayar']) { ?>
<?php foreach (['Tambah' => ['bi-plus', 'btn-primary', 'bi-save', 'Simpan'], 'Edit' => ['bi-pencil', 'btn-primary', 'bi-save', 'Simpan'], 'Hapus' => ['bi-trash', 'btn-danger', 'bi-trash', 'Ya, Hapus']] as $aksi => [$ikon, $kelas, $ikonTombol, $label]) { ?>
<!-- Sub modal pembayaran, dibuka di atas modal daftar pembayaran. -->
<div class="modal fade sub-modal" id="Modal<?php echo $aksi; ?>PembayaranOperasional" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="Proses<?php echo $aksi; ?>PembayaranOperasional" class="form-operasional" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi <?php echo $ikon; ?>"></i> <?php echo $aksi; ?> Pembayaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="Form<?php echo $aksi; ?>PembayaranOperasional">
                        <!-- Isi form dimuat melalui AJAX saat modal dibuka -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="Notifikasi<?php echo $aksi; ?>PembayaranOperasional">
                            <!-- Notifikasi proses muncul disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn <?php echo $kelas; ?>">
                        <i class="bi <?php echo $ikonTombol; ?>"></i> <?php echo $label; ?>
                    </button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php } ?>
<?php } ?>

<?php } ?>
