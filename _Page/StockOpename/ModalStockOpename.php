<?php
    // Modal hanya disiapkan untuk pengguna yang boleh membuka halaman ini
    include_once "_Page/Akses/_FungsiAkses.php";
    $csrfToken = TokenCsrf();
    $Ijin = [];
    foreach (['daftar' => 'Daftar Stok Opname', 'detail' => 'Detail Stok Opname', 'tambah' => 'Tambah Stok Opname', 'edit' => 'Edit Stok Opname', 'hapus' => 'Hapus Stok Opname', 'selesai' => 'Selesaikan Stok Opname', 'export' => 'Export Stok Opname'] as $kunci => $kode) {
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
                    <h5 class="modal-title text-dark"><i class="bi bi-funnel"></i> Filter Sesi Stok Opname</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="batas">Batas/Limit</label>
                            <select name="batas" id="batas" class="form-control">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                                <option value="250">250</option>
                                <option value="500">500</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="OrderBy">Mode Urutan</label>
                            <select name="OrderBy" id="OrderBy" class="form-control">
                                <option value="">Pilih</option>
                                <option value="tanggal">Tanggal</option>
                                <option value="jumlah_item">Jumlah Item</option>
                                <?php if (IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') === 'Ada') { ?>
                                    <option value="kelebihan">Kelebihan</option>
                                    <option value="kekurangan">Kekurangan</option>
                                <?php } ?>
                                <option value="status">Status</option>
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
                            <label for="status">Status</label>
                            <select name="status" id="status" class="form-control">
                                <option value="">Tampilkan Semua</option>
                                <option value="0">Dalam Pengerjaan</option>
                                <option value="1">Selesai</option>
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
<?php if ($Ijin['detail']) { ?>
<!-- Modal detail sesi stok opname. -->
<div class="modal fade" id="ModalDetailSesiOpname" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark"><i class="bi bi-info-circle"></i> Detail Sesi Stok Opname</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="FormDetailSesiOpname">
                <!-- Isi modal dimuat melalui AJAX -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="LihatSelengkapnya">
                    <i class="bi bi-list-check"></i> Lihat Selengkapnya
                </button>
                <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>
<?php } ?>

<?php if ($Ijin['tambah']) { ?>
<!-- Modal tambah sesi stok opname. -->
<div class="modal fade" id="ModalTambahSesiOpname" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambahSesiOpname" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Tambah Sesi Stok Opname</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormTambahSesiOpname">
                        <!-- Isi form dimuat melalui AJAX saat modal dibuka -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiTambahSesiOpname">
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

<?php if ($Ijin['edit']) { ?>
<!-- Modal edit sesi stok opname. -->
<div class="modal fade" id="ModalEditSesiOpname" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesEditSesiOpname" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-pencil"></i> Edit Sesi Stok Opname</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormEditSesiOpname">
                        <!-- Isi form dimuat melalui AJAX -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiEditSesiOpname">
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

<?php if ($Ijin['hapus']) { ?>
<!-- Modal konfirmasi hapus sesi stok opname. -->
<div class="modal fade" id="ModalHapusSesiOpname" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapusSesiOpname" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-trash"></i> Hapus Sesi Stok Opname</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapusSesiOpname">
                        <!-- Isi form dimuat melalui AJAX -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiHapusSesiOpname">
                            <!-- Notifikasi proses muncul disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-check"></i> Ya, Hapus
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
<!-- Modal batas, urutan, dan kata kunci rincian barang. -->
<div class="modal fade" id="ModalFilterRincian" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesFilterRincian" autocomplete="off">
                <input type="hidden" name="page" id="page_rincian" value="1">
                <input type="hidden" name="id_stok_opename" id="IdSesiRincian" class="id-sesi-rincian" value="">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-funnel"></i> Filter Rincian Stok Opname</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="batas_rincian">Batas/Limit</label>
                            <select name="batas" id="batas_rincian" class="form-control">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                                <option value="250">250</option>
                                <option value="500">500</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="OrderBy_rincian">Mode Urutan</label>
                            <select name="OrderBy" id="OrderBy_rincian" class="form-control">
                                <option value="kode_barang">Kode Barang</option>
                                <option value="nama_barang" selected>Nama Barang</option>
                                <option value="stok_awal">Stock Awal</option>
                                <option value="stok_akhir">Stock Akhir</option>
                                <option value="stok_gap">Selisih</option>
                                <?php if (IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') === 'Ada') { ?>
                                    <option value="harga">Harga</option>
                                    <option value="jumlah">Jumlah</option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="ShortBy_rincian">Tipe Urutan</label>
                            <select name="ShortBy" id="ShortBy_rincian" class="form-control">
                                <option value="DESC">Z To A</option>
                                <option value="ASC" selected>A To Z</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="kondisi_rincian">Kondisi</label>
                            <select name="kondisi" id="kondisi_rincian" class="form-control">
                                <option value="">Tampilkan Semua</option>
                                <option value="belum">Belum Dihitung</option>
                                <option value="sudah">Sudah Dihitung</option>
                                <option value="selisih">Ada Selisih</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="keyword_by_rincian">Dasar Pencarian</label>
                            <select name="keyword_by" id="keyword_by_rincian" class="form-control">
                                <option value="">Semua</option>
                                <option value="kode_barang">Kode Barang</option>
                                <option value="nama_barang">Nama Barang</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="keyword_rincian">Kata Kunci</label>
                            <input type="text" name="keyword" id="keyword_rincian" class="form-control">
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
<?php } ?>

<?php if ($Ijin['detail']) { ?>
<!-- Modal detail rincian stok opname. -->
<div class="modal fade" id="ModalDetailRincianOpname" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark"><i class="bi bi-info-circle"></i> Detail Rincian Stok Opname</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="FormDetailRincianOpname">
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

<?php if ($Ijin['edit']) { ?>
<!-- Modal hasil hitung barang (tambah atau ubah rincian). -->
<div class="modal fade" id="ModalEditRincianOpname" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesEditRincianOpname" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-pencil"></i> Hasil Hitung Barang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormEditRincianOpname">
                        <!-- Isi form dimuat melalui AJAX -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiEditRincianOpname">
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

<?php if ($Ijin['edit']) { ?>
<!-- Modal konfirmasi hapus rincian stok opname. -->
<div class="modal fade" id="ModalHapusRincianOpname" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapusRincianOpname" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-trash"></i> Hapus Rincian Stok Opname</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapusRincianOpname">
                        <!-- Isi form dimuat melalui AJAX -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiHapusRincianOpname">
                            <!-- Notifikasi proses muncul disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-check"></i> Ya, Hapus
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

<?php if ($Ijin['selesai']) { ?>
<!-- Modal konfirmasi selesaikan sesi stok opname. -->
<div class="modal fade" id="ModalSelesaikanSesiOpname" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesSelesaikanSesiOpname" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-check-circle"></i> Selesaikan Sesi Stok Opname</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormSelesaikanSesiOpname">
                        <!-- Isi form dimuat melalui AJAX -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiSelesaikanSesiOpname">
                            <!-- Notifikasi proses muncul disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check"></i> Ya, Selesaikan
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

<?php if ($Ijin['export']) { ?>
<!-- Modal export rincian sesi. -->
<div class="modal fade" id="ModalExportRincianOpname" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/StockOpename/ProsesExportRincianOpname.php" method="POST" target="_blank" id="ProsesExportRincianOpname">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-cloud-arrow-down"></i> Export Rincian Stok Opname</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="FormExportRincianOpname">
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

<!-- Modal cetak lembar hitung. -->
<div class="modal fade" id="ModalLembarHitungOpname" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/StockOpename/ProsesLembarHitungOpname.php" method="POST" target="_blank" id="ProsesLembarHitungOpname">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-printer"></i> Lembar Hitung Stok Opname</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="FormLembarHitungOpname">
                    <!-- Isi modal dimuat melalui AJAX -->
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check"></i> Cetak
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

<?php if ($Ijin['edit']) { ?>
<!-- Modal import hasil hitung. -->
<div class="modal fade" id="ModalImportHitungOpname" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesImportHitungOpname" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="id_stok_opename" class="id-sesi-rincian" value="">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-download"></i> Import Hasil Hitung</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info mb-3">
                        <strong>Petunjuk import hasil hitung</strong>
                        <ol class="mb-0 mt-2 ps-3">
                            <li>Unduh template melalui tombol di bawah. Isinya adalah barang yang belum dihitung pada sesi ini.</li>
                            <li>Isi Stock Akhir dengan jumlah fisik barang. Baris dengan Stock Akhir kosong dianggap belum dihitung.</li>
                            <li>Isi Keterangan jika terdapat selisih, dan jangan mengubah nama atau urutan judul kolom.</li>
                            <li>Stok barang langsung diganti dengan Stock Akhir. Lakukan import sebelum ada transaksi baru agar stok tidak tertimpa.</li>
                            <li>Baris yang tidak valid akan dilewati, dan alasannya ditampilkan setelah proses selesai.</li>
                        </ol>
                        <button type="submit" form="ProsesTemplateHitungOpname" class="btn btn-sm btn-primary mt-3">
                            <i class="bi bi-file-earmark-excel text-white"></i> Unduh Template
                        </button>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="file_hitung">File Hasil Hitung</label>
                            <label class="upload-dropzone" for="file_hitung">
                                <input type="file" name="file_hitung" id="file_hitung" class="upload-dropzone__input" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                                <i class="bi bi-cloud-arrow-up upload-dropzone__icon" aria-hidden="true"></i>
                                <span class="upload-dropzone__title">Seret file Excel ke sini atau klik untuk memilih</span>
                                <small class="upload-dropzone__description">Format .xlsx, maksimal 5 MB dan 5.000 baris</small>
                                <small class="upload-dropzone__filename">Belum ada file dipilih</small>
                            </label>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiImportHitungOpname">
                            <!-- Hasil import muncul disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check"></i> Mulai Import
                    </button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Form unduh template dipisahkan karena form tidak boleh bersarang -->
<form action="_Page/StockOpename/ProsesTemplateHitungOpname.php" method="POST" target="_blank" id="ProsesTemplateHitungOpname">
    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
    <input type="hidden" name="id_stok_opename" class="id-sesi-rincian" value="">
</form>
<?php } ?>

<?php } ?>
