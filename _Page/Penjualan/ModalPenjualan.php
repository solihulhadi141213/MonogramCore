<?php
    // Modal hanya disiapkan untuk pengguna yang boleh membuka halaman ini
    include_once "_Page/Akses/_FungsiAkses.php";
    include_once "_Page/Penjualan/_FungsiPenjualan.php";
    $csrfToken = TokenCsrf();
    $Ijin = [];
    foreach (['daftar' => 'Daftar Penjualan', 'detail' => 'Detail Penjualan', 'anggota' => 'Detail Member', 'pengaturan' => 'Pengaturan Penjualan'] as $kunci => $kode) {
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

<?php foreach (['detail' => ['ModalDetailPenjualan', 'FormDetailPenjualan', 'Detail Transaksi', 'modal-xl'], 'anggota' => ['ModalDetailAnggota', 'FormDetailAnggota', 'Detail Member', 'modal-md']] as $kunci => [$idModal, $idIsi, $judul, $ukuran]) { ?>
<?php if ($Ijin[$kunci]) { ?>
<!-- Modal detail transaksi dan detail member. -->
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
