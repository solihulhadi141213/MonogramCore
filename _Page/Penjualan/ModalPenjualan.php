<?php
    // Modal hanya disiapkan untuk pengguna yang boleh membuka halaman ini
    include_once "_Page/Akses/_FungsiAkses.php";
    include_once "_Page/Penjualan/_FungsiPenjualan.php";
    $csrfToken = TokenCsrf();
    $Ijin = [];
    foreach (['daftar' => 'Daftar Penjualan', 'detail' => 'Detail Penjualan', 'tambah' => 'Tambah Penjualan', 'edit' => 'Edit Penjualan', 'hapus' => 'Hapus Penjualan', 'retur' => 'Retur Penjualan', 'bayar' => 'Pembayaran Penjualan', 'cetak' => 'Cetak Invoice', 'export' => 'Export Penjualan', 'anggota' => 'Detail Member', 'pengaturan' => 'Pengaturan Penjualan'] as $kunci => $kode) {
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
                    <h5 class="modal-title text-dark"><i class="bi bi-funnel"></i> Filter Penjualan</h5>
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
                                <option value="nama_anggota">Member</option>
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
                                <?php foreach (KATEGORI_PENJUALAN as $kategori) { ?>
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
                                <?php foreach (STATUS_PENJUALAN as $nilai => $label) { ?>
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
                            <input type="text" name="keyword" id="keyword" class="form-control" placeholder="Kode transaksi atau nama member">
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

<?php foreach (['detail' => ['ModalDetailPenjualan', 'FormDetailPenjualan', 'Detail Transaksi', 'modal-xl'], 'anggota' => ['ModalDetailAnggota', 'FormDetailAnggota', 'Detail Member', 'modal-md'], 'bayar' => ['ModalPembayaranPenjualan', 'FormPembayaranPenjualan', 'Pembayaran', 'modal-lg']] as $kunci => [$idModal, $idIsi, $judul, $ukuran]) { ?>
<?php if ($Ijin[$kunci]) { ?>
<!-- Modal detail transaksi, detail member, dan daftar pembayaran. -->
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
                <?php if ($kunci === 'detail' && $Ijin['cetak']) { ?>
                <button type="button" class="btn btn-outline-dark cetak-nota-simple">
                    <i class="bi bi-receipt"></i> Nota Simple
                </button>
                <button type="button" class="btn btn-outline-dark cetak-nota-besar">
                    <i class="bi bi-printer"></i> Nota Besar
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

<?php if ($Ijin['tambah'] || $Ijin['retur']) { ?>
<!-- Modal pilihan jenis transaksi. -->
<div class="modal fade" id="ModalPilihPenjualan" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Pilih Jenis Transaksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <button type="button" class="btn btn-outline-primary w-100 h-100 p-4" style="text-transform: none;" id="PilihTambahPenjualan"<?php echo $Ijin['tambah'] ? '' : ' disabled'; ?>>
                            <i class="bi bi-cart-plus fs-1 d-block mb-2"></i>
                            <b class="d-block fs-5 mb-2">Penjualan</b>
                            <span class="d-block">Barang keluar dari stok dan uang masuk ke kas. Member dapat membayar sebagian sebagai piutang.</span>
                        </button>
                    </div>
                    <div class="col-md-6">
                        <button type="button" class="btn btn-outline-warning w-100 h-100 p-4" style="text-transform: none;" id="PilihTambahRetur"<?php echo $Ijin['retur'] ? '' : ' disabled'; ?>>
                            <i class="bi bi-arrow-return-left fs-1 d-block mb-2"></i>
                            <b class="d-block fs-5 mb-2">Retur Penjualan</b>
                            <span class="d-block">Barang dikembalikan pembeli dari transaksi sebelumnya. Nilainya memotong piutang atau dikembalikan dari kas.</span>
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

<?php if ($Ijin['tambah'] || $Ijin['edit']) { ?>
<!-- Modal tambah dan edit rincian barang. -->
<div class="modal fade" id="ModalRincianPenjualan" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesRincianPenjualan" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-list-ul"></i> <span id="JudulRincianPenjualan">Tambah Rincian</span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormRincianPenjualan">
                        <!-- Isi form dimuat melalui AJAX saat modal dibuka -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiRincianPenjualan">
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

<!-- Modal scan barcode; tetap terbuka agar beberapa barang dapat discan berurutan. -->
<div class="modal fade" id="ModalScanPenjualan" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ScanPenjualan" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-upc-scan"></i> Scan Barang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="KodeScanPenjualan">Kode Barang</label>
                        <input type="text" class="form-control" name="kode_barang" id="KodeScanPenjualan" maxlength="50" placeholder="Scan / Ketik Kode Barang" required>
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

<!-- Modal konfirmasi mengosongkan transaksi. -->
<div class="modal fade" id="ModalResetPenjualan" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesResetPenjualan">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="semua" value="1">
                <input type="hidden" name="id_transaksi" value="">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-arrow-counterclockwise"></i> Reset Transaksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger text-center" id="PesanResetPenjualan">
                        <!-- Pesan menyesuaikan mode tambah atau edit -->
                    </div>
                    <div id="NotifikasiResetPenjualan">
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
<?php } ?>

<?php foreach (['Tambah' => ['bi-plus', 'btn-primary', 'bi-save', 'Simpan'], 'Edit' => ['bi-pencil', 'btn-primary', 'bi-save', 'Simpan'], 'Hapus' => ['bi-trash', 'btn-danger', 'bi-trash', 'Ya, Hapus']] as $aksi => [$ikon, $kelas, $ikonTombol, $label]) { ?>
<?php if ($Ijin['bayar']) { ?>
<!-- Sub modal pembayaran, dibuka di atas modal daftar pembayaran. -->
<div class="modal fade sub-modal" id="Modal<?php echo $aksi; ?>PembayaranPenjualan" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="Proses<?php echo $aksi; ?>PembayaranPenjualan" class="form-pembayaran-penjualan" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi <?php echo $ikon; ?>"></i> <?php echo $aksi; ?> Pembayaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="Form<?php echo $aksi; ?>PembayaranPenjualan">
                        <!-- Isi form dimuat melalui AJAX saat modal dibuka -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="Notifikasi<?php echo $aksi; ?>PembayaranPenjualan">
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
<!-- Modal konfirmasi hapus penjualan. -->
<div class="modal fade" id="ModalHapusPenjualan" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapusPenjualan">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-trash"></i> Hapus Penjualan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapusPenjualan">
                        <!-- Isi form dimuat melalui AJAX saat modal dibuka -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiHapusPenjualan">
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

<?php if ($Ijin['retur']) { ?>
<!-- Modal tambah retur penjualan. -->
<div class="modal fade" id="ModalReturPenjualan" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesReturPenjualan" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-arrow-return-left"></i> Tambah Retur Penjualan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormReturPenjualan">
                        <!-- Isi form dimuat melalui AJAX saat modal dibuka -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiReturPenjualan">
                            <!-- Notifikasi proses muncul disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary" id="SimpanReturPenjualan">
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

<?php if ($Ijin['retur']) { ?>
<!-- Modal konfirmasi hapus retur. -->
<div class="modal fade" id="ModalHapusReturPenjualan" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapusReturPenjualan">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-trash"></i> Hapus Retur Penjualan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapusReturPenjualan">
                        <!-- Isi form dimuat melalui AJAX saat modal dibuka -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiHapusReturPenjualan">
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

<?php if ($Ijin['cetak']) { ?>
<!-- Form pembuka nota pada tab baru; alamat dan ID transaksi diisi Penjualan.js. -->
<form method="POST" target="_blank" id="FormNotaPenjualan">
    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
    <input type="hidden" name="id_transaksi" value="">
</form>

<!-- Modal setelah penjualan tersimpan. -->
<div class="modal fade" id="ModalSelesaiPenjualan" tabindex="-1">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark"><i class="bi bi-check-circle"></i> Penjualan Tersimpan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <div class="mb-2" id="KodeSelesaiPenjualan"></div>
                <div>Kembalian</div>
                <b class="fs-2" id="KembalianSelesaiPenjualan"></b>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-dark cetak-nota-simple">
                    <i class="bi bi-receipt"></i> Nota Simple
                </button>
                <button type="button" class="btn btn-outline-dark cetak-nota-besar">
                    <i class="bi bi-printer"></i> Nota Besar
                </button>
                <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>
<?php } ?>

<?php if ($Ijin['export']) { ?>
<!-- Modal export daftar penjualan ke Excel. -->
<div class="modal fade" id="ModalExportPenjualan" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/Penjualan/ProsesExportPenjualan.php" method="POST" target="_blank" id="ProsesExportPenjualan">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-cloud-arrow-down"></i> Export Penjualan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="FormExportPenjualan">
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

<?php if ($Ijin['detail']) { ?>
<!-- Modal pemeriksaan kecocokan data. -->
<div class="modal fade" id="ModalPemeriksaanPenjualan" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark"><i class="bi bi-clipboard-check"></i> Pemeriksaan Data</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="PemeriksaanPenjualan">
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

<?php if ($Ijin['pengaturan']) { ?>
<!-- Modal PPN bawaan. -->
<div class="modal fade" id="ModalPengaturanPenjualan" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesPengaturanPenjualan" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-gear"></i> Pengaturan PPN</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormPengaturanPenjualan">
                        <!-- Isi form dimuat melalui AJAX saat modal dibuka -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiPengaturanPenjualan">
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
<?php } ?>

<?php } ?>
