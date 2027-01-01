<?php
    // Modal hanya disiapkan untuk pengguna yang boleh membuka halaman ini
    include_once "_Page/Akses/_FungsiAkses.php";
    include_once "_Page/Pembelian/_FungsiPembelian.php";
    $csrfToken = TokenCsrf();
    $Ijin = [];
    foreach (['daftar' => 'Daftar Pembelian', 'detail' => 'Detail Pembelian', 'supplier' => 'Detail Supplier', 'tambah' => 'Tambah Pembelian', 'edit' => 'Edit Pembelian', 'hapus' => 'Hapus Pembelian', 'retur' => 'Retur Pembelian', 'cetak' => 'Cetak Pembelian', 'export' => 'Export Pembelian', 'bayar' => 'Pembayaran Pembelian', 'supplier_baru' => 'Tambah Supplier', 'barang_baru' => 'Tambah Barang'] as $kunci => $kode) {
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
                    <h5 class="modal-title text-dark"><i class="bi bi-funnel"></i> Filter Pembelian</h5>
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
                                <option value="nama_supplier">Supplier</option>
                                <option value="jumlah">Jumlah</option>
                                <option value="pembayaran">Pembayaran</option>
                                <option value="selisih">Selisih</option>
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
                            <label for="kategori">Kategori</label>
                            <select name="kategori" id="kategori" class="form-control">
                                <option value="">Tampilkan Semua</option>
                                <?php foreach (KATEGORI_PEMBELIAN as $kategori) { ?>
                                    <option value="<?php echo $kategori; ?>"><?php echo $kategori; ?></option>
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
                            <input type="text" name="keyword" id="keyword" class="form-control" placeholder="Kode, nama supplier, atau nomor faktur">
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

<?php foreach (['detail' => ['ModalDetailPembelian', 'FormDetailPembelian', 'Detail Transaksi', 'modal-xl'], 'supplier' => ['ModalDetailSupplier', 'FormDetailSupplier', 'Detail Supplier', 'modal-md'], 'bayar' => ['ModalPembayaranPembelian', 'FormPembayaranPembelian', 'Pembayaran', 'modal-lg']] as $kunci => [$idModal, $idIsi, $judul, $ukuran]) { ?>
<?php if ($Ijin[$kunci]) { ?>
<!-- Modal detail transaksi, detail supplier, dan daftar pembayaran. -->
<div class="modal fade" id="<?php echo $idModal; ?>" tabindex="-1">
    <div class="modal-dialog <?php echo $ukuran; ?>">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark"><i class="bi bi-info-circle"></i> <?php echo $judul; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="<?php echo $idIsi; ?>">
                <!-- Isi modal dimuat melalui AJAX -->
            </div>
            <div class="modal-footer">
                <?php if ($kunci === 'detail' && $Ijin['cetak']) { ?>
                <button type="button" class="btn btn-outline-dark cetak-nota-pembelian">
                    <i class="bi bi-printer"></i> Cetak Nota
                </button>
                <?php } ?>
                <?php if ($kunci === 'detail') { ?>
                <button type="button" class="btn btn-primary" id="LihatSelengkapnya">
                    <i class="bi bi-box-arrow-up-right"></i> Lihat Selengkapnya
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

<?php if ($Ijin['cetak']) { ?>
<!-- Form pembuka nota pada tab baru; ID transaksi diisi Pembelian.js. -->
<form action="_Page/Pembelian/NotaPembelian.php" method="POST" target="_blank" id="FormNotaPembelian">
    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
    <input type="hidden" name="id_transaksi" value="">
</form>
<?php } ?>

<?php if ($Ijin['detail']) { ?>
<!-- Modal pemeriksaan kecocokan data. -->
<div class="modal fade" id="ModalPemeriksaanPembelian" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark"><i class="bi bi-clipboard-check"></i> Pemeriksaan Data</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="PemeriksaanPembelian">
                <!-- Isi modal dimuat melalui AJAX -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>
<?php } ?>

<?php if ($Ijin['export']) { ?>
<!-- Modal export daftar pembelian ke Excel. -->
<div class="modal fade" id="ModalExportPembelian" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/Pembelian/ProsesExportPembelian.php" method="POST" target="_blank" id="ProsesExportPembelian">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-cloud-arrow-down"></i> Export Pembelian</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="FormExportPembelian">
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

<?php if ($Ijin['tambah'] || $Ijin['retur']) { ?>
<!-- Modal pilihan jenis transaksi yang akan ditambahkan. -->
<div class="modal fade" id="ModalPilihPembelian" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Pilih Jenis Transaksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <button type="button" class="btn btn-outline-primary w-100 h-100 p-4" style="text-transform: none;" id="PilihTambahPembelian"<?php echo $Ijin['tambah'] ? '' : ' disabled'; ?>>
                            <i class="bi bi-bag-plus fs-1 d-block mb-2"></i>
                            <b class="d-block fs-5 mb-2">Pembelian</b>
                            <span class="d-block">Barang masuk ke stok dan uang keluar dari kas. Kekurangan pembayaran dicatat sebagai utang.</span>
                        </button>
                    </div>
                    <div class="col-md-6">
                        <button type="button" class="btn btn-outline-warning w-100 h-100 p-4" style="text-transform: none;" id="PilihTambahRetur"<?php echo $Ijin['retur'] ? '' : ' disabled'; ?>>
                            <i class="bi bi-arrow-return-left fs-1 d-block mb-2"></i>
                            <b class="d-block fs-5 mb-2">Retur Pembelian</b>
                            <span class="d-block">Barang dikembalikan ke supplier dari pembelian sebelumnya. Nilainya memotong utang atau diterima ke kas.</span>
                        </button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>
<?php } ?>

<?php if ($Ijin['retur']) { ?>
<!-- Modal tambah retur pembelian. -->
<div class="modal fade" id="ModalReturPembelian" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesReturPembelian" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-arrow-return-left"></i> Tambah Retur Pembelian</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormReturPembelian">
                        <!-- Isi form dimuat melalui AJAX saat modal dibuka -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiReturPembelian">
                            <!-- Notifikasi proses muncul disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary" id="SimpanReturPembelian">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal konfirmasi hapus retur pembelian. -->
<div class="modal fade" id="ModalHapusReturPembelian" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapusReturPembelian">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-trash"></i> Hapus Retur Pembelian</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapusReturPembelian">
                        <!-- Isi form dimuat melalui AJAX saat modal dibuka -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiHapusReturPembelian">
                            <!-- Notifikasi proses muncul disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash"></i> Ya, Hapus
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

<?php if ($Ijin['tambah'] || $Ijin['edit']) { ?>
<!-- Modal scan barcode; tetap terbuka agar beberapa barang dapat discan berurutan. -->
<div class="modal fade" id="ModalScanPembelian" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ScanPembelian" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-upc-scan"></i> Scan Barang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="KodeScanPembelian">Kode Barang</label>
                        <input type="text" class="form-control" name="kode_barang" id="KodeScanPembelian" maxlength="50" placeholder="Scan / Ketik Kode Barang" required>
                        <small>Setiap scan menambahkan 1 barang. Tutup modal ini setelah semua barang discan.</small>
                    </div>
                    <div id="NotifikasiModalScan" aria-live="polite">
                        <!-- Hasil scan muncul disini -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-plus"></i> Tambahkan
                    </button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal tambah dan edit rincian barang. -->
<div class="modal fade" id="ModalRincianPembelian" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesRincianPembelian" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-list-ul"></i> <span id="JudulRincianPembelian">Tambah Rincian</span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormRincianPembelian">
                        <!-- Isi form dimuat melalui AJAX saat modal dibuka -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiRincianPembelian">
                            <!-- Notifikasi proses muncul disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal konfirmasi mengosongkan transaksi. -->
<div class="modal fade" id="ModalResetPembelian" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesResetPembelian">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="semua" value="1">
                <input type="hidden" name="id_transaksi" value="">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-arrow-counterclockwise"></i> Reset Transaksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger text-center" id="PesanResetPembelian">
                        <!-- Pesan menyesuaikan mode tambah atau edit -->
                    </div>
                    <div id="NotifikasiResetPembelian">
                        <!-- Notifikasi proses muncul disini -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-arrow-counterclockwise"></i> Ya, Reset
                    </button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($Ijin['supplier_baru']) { ?>
<!-- Modal supplier baru, langsung tersimpan ke data supplier. -->
<div class="modal fade sub-modal" id="ModalSupplierPembelian" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesSupplierPembelian" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-truck"></i> Supplier Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="NamaSupplierBaru">Nama Supplier</label>
                        <input type="text" class="form-control" name="nama_supplier" id="NamaSupplierBaru" maxlength="255" required>
                    </div>
                    <div class="mb-3">
                        <label for="KontakSupplierBaru">Kontak (opsional)</label>
                        <input type="text" inputmode="tel" class="form-control" name="kontak_supplier" id="KontakSupplierBaru" maxlength="20" placeholder="081234567890">
                    </div>
                    <div class="mb-3">
                        <label for="AlamatSupplierBaru">Alamat (opsional)</label>
                        <textarea class="form-control" name="alamat_supplier" id="AlamatSupplierBaru" rows="2" maxlength="1000"></textarea>
                    </div>
                    <div id="NotifikasiSupplierPembelian">
                        <!-- Notifikasi proses muncul disini -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Simpan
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

<?php if ($Ijin['barang_baru']) { ?>
<!-- Modal barang baru, dibuka di atas modal rincian dan langsung tersimpan ke data barang. -->
<div class="modal fade sub-modal" id="ModalBarangPembelian" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesBarangPembelian" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-box"></i> Barang Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormBarangPembelian">
                        <!-- Isi form dimuat melalui AJAX saat modal dibuka -->
                    </div>
                    <div id="NotifikasiBarangPembelian">
                        <!-- Notifikasi proses muncul disini -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Simpan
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

<?php foreach (['Tambah' => ['bi-plus', 'btn-primary', 'bi-save', 'Simpan'], 'Edit' => ['bi-pencil', 'btn-primary', 'bi-save', 'Simpan'], 'Hapus' => ['bi-trash', 'btn-danger', 'bi-trash', 'Ya, Hapus']] as $aksi => [$ikon, $kelas, $ikonTombol, $label]) { ?>
<?php if ($Ijin['bayar']) { ?>
<!-- Sub modal pembayaran, dibuka di atas modal daftar pembayaran. -->
<div class="modal fade sub-modal" id="Modal<?php echo $aksi; ?>PembayaranPembelian" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="Proses<?php echo $aksi; ?>PembayaranPembelian" class="form-pembayaran-pembelian" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi <?php echo $ikon; ?>"></i> <?php echo $aksi; ?> Pembayaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="Form<?php echo $aksi; ?>PembayaranPembelian">
                        <!-- Isi form dimuat melalui AJAX saat modal dibuka -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="Notifikasi<?php echo $aksi; ?>PembayaranPembelian">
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

<?php if ($Ijin['hapus']) { ?>
<!-- Modal konfirmasi hapus pembelian. -->
<div class="modal fade" id="ModalHapusPembelian" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapusPembelian">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-trash"></i> Hapus Pembelian</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapusPembelian">
                        <!-- Isi form dimuat melalui AJAX saat modal dibuka -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiHapusPembelian">
                            <!-- Notifikasi proses muncul disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash"></i> Ya, Hapus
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
