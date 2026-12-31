<?php
    // Modal hanya disiapkan untuk pengguna yang boleh membuka halaman ini
    include_once "_Page/Akses/_FungsiAkses.php";
    $csrfToken = TokenCsrf();
    $Ijin = [];
    foreach (['daftar' => 'Daftar Kode Batch', 'detail' => 'Detail Kode Batch', 'tambah' => 'Tambah Kode Batch', 'edit' => 'Edit Kode Batch', 'hapus' => 'Hapus Kode Batch', 'export' => 'Export Kode Batch', 'import' => 'Import Kode Batch'] as $kunci => $kode) {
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
                    <h5 class="modal-title text-dark"><i class="bi bi-funnel"></i> Filter Kode Batch</h5>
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
                                <option value="kode_barang">Kode Barang</option>
                                <option value="nama_barang">Nama Barang</option>
                                <option value="no_batch">No Batch</option>
                                <option value="qty_batch">QTY</option>
                                <option value="expired_date">Expired Date</option>
                                <option value="reminder_date">Reminder Date</option>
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
                            <label for="kondisi">Kondisi</label>
                            <select name="kondisi" id="kondisi" class="form-control">
                                <option value="">Semua</option>
                                <option value="segera">Segera Kedaluwarsa</option>
                                <option value="kedaluwarsa">Kedaluwarsa</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="keyword_by">Dasar Pencarian</label>
                            <select name="keyword_by" id="keyword_by" class="form-control">
                                <option value="">Pilih</option>
                                <option value="kode_barang">Kode Barang</option>
                                <option value="nama_barang">Nama Barang</option>
                                <option value="no_batch">No Batch</option>
                                <option value="status">Status</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12" id="FormFilter">
                            <label for="keyword">Kata Kunci</label>
                            <input type="text" name="keyword" id="keyword" class="form-control">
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
<!-- Modal detail kode batch. -->
<div class="modal fade" id="ModalDetailKodeBatch" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark"><i class="bi bi-info-circle"></i> Detail Kode Batch</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="FormDetailKodeBatch">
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

<?php if ($Ijin['tambah']) { ?>
<!-- Modal tambah kode batch. -->
<div class="modal fade" id="ModalTambahKodeBatch" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambahKodeBatch" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Tambah Kode Batch</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormTambahKodeBatch">
                        <!-- Isi form dimuat melalui AJAX saat modal dibuka -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiTambahKodeBatch">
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
<!-- Modal edit kode batch. -->
<div class="modal fade" id="ModalEditKodeBatch" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesEditKodeBatch" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-pencil"></i> Edit Kode Batch</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormEditKodeBatch">
                        <!-- Isi form dimuat melalui AJAX -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiEditKodeBatch">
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
<!-- Modal konfirmasi hapus kode batch. -->
<div class="modal fade" id="ModalHapusKodeBatch" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapusKodeBatch" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-trash"></i> Hapus Kode Batch</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapusKodeBatch">
                        <!-- Isi form dimuat melalui AJAX -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiHapusKodeBatch">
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

<?php if ($Ijin['export']) { ?>
<!-- Modal export kode batch. -->
<div class="modal fade" id="ModalExportKodeBatch" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/BarangExpired/ProsesExportKodeBatch.php" method="POST" target="_blank" id="ProsesExportKodeBatch">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-cloud-arrow-down"></i> Export Kode Batch</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="FormExportKodeBatch">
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

<?php if ($Ijin['import']) { ?>
<!-- Modal import kode batch. -->
<div class="modal fade" id="ModalImportKodeBatch" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesImportKodeBatch" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-download"></i> Import Kode Batch</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info mb-3">
                        <strong>Petunjuk import kode batch</strong>
                        <ol class="mb-0 mt-2 ps-3">
                            <li>Unduh template melalui tombol di bawah, lalu isi pada sheet Data Kode Batch.</li>
                            <li>Hapus atau ganti baris contoh, dan jangan mengubah nama atau urutan judul kolom.</li>
                            <li>Semua kolom wajib diisi. Kode Barang harus sudah terdaftar pada master barang.</li>
                            <li>Tanggal ditulis dengan format DD/MM/YYYY, dan Reminder Date tidak boleh melewati Expired Date.</li>
                            <li>Status diisi salah satu dari Terdaftar, Terjual, Rusak, Hilang, atau Lainnya.</li>
                            <li>Baris yang tidak valid atau no batchnya sudah terdaftar pada barang yang sama akan dilewati, dan alasannya ditampilkan setelah proses selesai.</li>
                        </ol>
                        <button type="submit" form="ProsesTemplateKodeBatch" class="btn btn-sm btn-primary mt-3">
                            <i class="bi bi-file-earmark-excel text-white"></i> Unduh Template
                        </button>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="file_batch">File Kode Batch</label>
                            <label class="upload-dropzone" for="file_batch">
                                <input type="file" name="file_batch" id="file_batch" class="upload-dropzone__input" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                                <i class="bi bi-cloud-arrow-up upload-dropzone__icon" aria-hidden="true"></i>
                                <span class="upload-dropzone__title">Seret file Excel ke sini atau klik untuk memilih</span>
                                <small class="upload-dropzone__description">Format .xlsx, maksimal 5 MB dan 5.000 baris</small>
                                <small class="upload-dropzone__filename">Belum ada file dipilih</small>
                            </label>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiImportKodeBatch">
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
<form action="_Page/BarangExpired/ProsesTemplateKodeBatch.php" method="POST" target="_blank" id="ProsesTemplateKodeBatch">
    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
</form>
<?php } ?>

<?php } ?>
