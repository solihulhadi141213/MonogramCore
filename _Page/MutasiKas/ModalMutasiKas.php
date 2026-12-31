<?php
    // Modal hanya disiapkan untuk pengguna yang boleh membuka halaman ini
    include_once "_Page/Akses/_FungsiAkses.php";
    include_once "_Page/MutasiKas/_FungsiMutasiKas.php";
    $csrfToken = TokenCsrf();
    $Ijin = [];
    foreach (['daftar' => 'Daftar Mutasi Kas', 'detail' => 'Detail Mutasi Kas', 'tambah' => 'Tambah Mutasi Kas', 'edit' => 'Edit Mutasi Kas', 'hapus' => 'Hapus Mutasi Kas', 'export' => 'Export Mutasi Kas'] as $kunci => $kode) {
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
                    <h5 class="modal-title text-dark"><i class="bi bi-funnel"></i> Filter Mutasi Kas</h5>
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
                                <option value="datetime_transaksi">Tanggal</option>
                                <option value="kode_transaksi">Kode</option>
                                <option value="nama_kas_asal">Kas Asal</option>
                                <option value="nama_kas_tujuan">Kas Tujuan</option>
                                <option value="jumlah">Nominal</option>
                                <option value="biaya">Biaya</option>
                                <option value="metode">Metode</option>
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
                            <label for="id_kas">Kas</label>
                            <select name="id_kas" id="id_kas" class="form-control">
                                <option value="">Tampilkan Semua</option>
                                <?php foreach ($Conn->query("SELECT id_kas, nama_kas FROM kas ORDER BY nama_kas ASC, id_kas ASC") as $kas) { ?>
                                    <option value="<?php echo (int)$kas['id_kas']; ?>"><?php echo Esc($kas['nama_kas']); ?></option>
                                <?php } ?>
                            </select>
                            <small>Mencari mutasi yang memakai kas ini, baik sebagai asal maupun tujuan</small>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="metode">Metode</label>
                            <select name="metode" id="metode" class="form-control">
                                <option value="">Tampilkan Semua</option>
                                <?php foreach (DaftarMetode($Conn) as $metode) { ?>
                                    <option value="<?php echo Esc($metode); ?>"><?php echo Esc($metode); ?></option>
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
                            <label for="keyword">Kode Mutasi</label>
                            <input type="text" name="keyword" id="keyword" class="form-control" placeholder="MUT-">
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
<!-- Modal detail mutasi kas. -->
<div class="modal fade" id="ModalDetailMutasiKas" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark"><i class="bi bi-info-circle"></i> Detail Mutasi Kas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="FormDetailMutasiKas">
                <!-- Isi modal dimuat melalui AJAX -->
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary" form="CetakMutasiKas">
                    <i class="bi bi-printer"></i> Cetak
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
<!-- Modal tambah mutasi kas. -->
<div class="modal fade" id="ModalTambahMutasiKas" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambahMutasiKas" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Tambah Mutasi Kas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormTambahMutasiKas">
                        <!-- Isi form dimuat melalui AJAX saat modal dibuka -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiTambahMutasiKas">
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
<!-- Modal edit mutasi kas. -->
<div class="modal fade" id="ModalEditMutasiKas" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesEditMutasiKas" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-pencil"></i> Edit Mutasi Kas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormEditMutasiKas">
                        <!-- Isi form dimuat melalui AJAX -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiEditMutasiKas">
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
<!-- Modal konfirmasi hapus mutasi kas. -->
<div class="modal fade" id="ModalHapusMutasiKas" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapusMutasiKas" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-trash"></i> Hapus Mutasi Kas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapusMutasiKas">
                        <!-- Isi form dimuat melalui AJAX -->
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiHapusMutasiKas">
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
<!-- Modal export mutasi kas. -->
<div class="modal fade" id="ModalExportMutasiKas" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/MutasiKas/ProsesExportMutasiKas.php" method="POST" target="_blank" id="ProsesExportMutasiKas">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-cloud-arrow-down"></i> Export Mutasi Kas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="FormExportMutasiKas">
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

<?php } ?>
