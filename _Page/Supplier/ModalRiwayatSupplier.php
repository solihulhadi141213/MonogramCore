<?php
    // Modal riwayat transaksi, hanya dimuat pada halaman detail supplier
    if (!function_exists('TokenCsrf')) {
        http_response_code(404);
        exit;
    }
?>
<div class="modal fade" id="ModalFilterriwayatTransaksi" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesFilterriwayatTransaksi">
                <input type="hidden" name="page" id="page_riwayat_transaksi" value="1">
                <input type="hidden" name="id_supplier" id="put_id_supplier_on_riwayat_transaksi" value="1">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-funnel"></i> Filter Riwayat Transaksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-2">
                        <div class="col-4">
                            <label for="batas_riwayat_transaksi">Limit/Batas</label>
                        </div>
                        <div class="col-8">
                            <select name="batas" id="batas_riwayat_transaksi" class="form-control">
                                <option value="5">5</option>
                                <option selected value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                                <option value="250">250</option>
                                <option value="500">500</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4">
                            <label for="OrderByRiwayatTransaksi">Mode Urutan</label>
                        </div>
                        <div class="col-8">
                            <select name="OrderBy" id="OrderByRiwayatTransaksi" class="form-control">
                                <option value="">Pilih</option>
                                <option value="kategori">Kategori</option>
                                <option value="tanggal">Tanggal</option>
                                <option value="status">Status</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4">
                            <label for="ShortByRiwayatTransaksi">Tipe Urutan</label>
                        </div>
                        <div class="col-8">
                            <select name="ShortBy" id="ShortByRiwayatTransaksi" class="form-control">
                                <option value="DESC">Z To A</option>
                                <option value="ASC">A To Z</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4">
                            <label for="keyword_by_riwayat_transaksi">Pencarian</label>
                        </div>
                        <div class="col-8">
                            <select name="keyword_by" id="keyword_by_riwayat_transaksi" class="form-control">
                                <option value="">Pilih</option>
                                <option value="kategori">Kategori</option>
                                <option value="tanggal">Tanggal</option>
                                <option value="status">Status</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4">
                            <label for="keyword_riwayat_transaksi">Kata Kunci</label>
                        </div>
                        <div class="col-8" id="FormFilterKeywordRiwayatTransaksi">
                            <input type="text" name="keyword" id="keyword_riwayat_transaksi" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success btn-rounded">
                        <i class="bi bi-save"></i> Filter
                    </button>
                    <button type="button" class="btn btn-dark btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="ModalDetailTransaksi" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="index.php" method="GET">
                <input type="hidden" name="Page" value="Pembelian">
                <input type="hidden" name="Sub" value="DetailPembelian">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-info-circle"></i> Detail Transaksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-12" id="FormDetailTransaksi">
                            <!-- Form Detail Transaksi Disini -->
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12">
                            <div class="table table-responsive">
                                <table class="table table-hover table-striped">
                                    <thead>
                                        <tr>
                                            <th><b>No</b></th>
                                            <th><b>Barang</b></th>
                                            <th><b>QTY</b></th>
                                            <th><b>Harga</b></th>
                                            <th><b>PPN</b></th>
                                            <th><b>Diskon</b></th>
                                            <th><b>Subtotal</b></th>
                                        </tr>
                                    </thead>
                                    <tbody id="ListRincianTransaksi">
                                        <!-- List Detail Transaksi Disini -->
                                    </tbody>
                                </table>
                            </div>
                            
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-outline-info btn-rounded" id="ButtonSelengkapnyaTransaksi">
                        <i class="bi bi-three-dots"></i> Selengkapnya
                    </button>
                    <button type="button" class="btn btn-dark btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="ModalExportTransaksi" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesExportTransaksi">
                <input type="hidden" name="id_supplier" id="put_id_supplier_for_export_transaksi">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-download"></i> Export Riwayat Transaksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-4"><small>Nama Supplier</small></div>
                        <div class="col-8"><small class="text text-muted" id="put_nama_supplier"></small></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><small>Format</small></div>
                        <div class="col-8"><small class="text text-muted">Excel</small></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4">
                            <label for="periode_transaksi_1"><small>Periode Awal</small></label>
                        </div>
                        <div class="col-8">
                            <input type="date" class="form-control" name="periode_transaksi_1" id="periode_transaksi_1">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4">
                            <label for="periode_transaksi_2"><small>Periode Akhir</small></label>
                        </div>
                        <div class="col-8">
                            <input type="date" class="form-control" name="periode_transaksi_2" id="periode_transaksi_2">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12" id="NotifikasiExportTransaksi">
                            <!-- Notifikasi Export Transaksi Disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-success btn-rounded" id="ButtonExportTransaksi">
                        <i class="bi bi-download"></i> Download/Export
                    </button>
                    <button type="button" class="btn btn-dark btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="ModalFilterRincian" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesFilterRincian">
                <input type="hidden" name="page" id="page_riwayat_rincian_transaksi" value="1">
                <input type="hidden" name="id_supplier" id="put_id_supplier_on_riwayat_rincian_transaksi" value="1">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-funnel"></i> Filter Riwayat Rincian Transaksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-2">
                        <div class="col-4">
                            <label for="batas_riwayat_rincian_transaksi">Limit/Batas</label>
                        </div>
                        <div class="col-8">
                            <select name="batas" id="batas_riwayat_rincian_transaksi" class="form-control">
                                <option value="5">5</option>
                                <option selected value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                                <option value="250">250</option>
                                <option value="500">500</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4">
                            <label for="OrderByRiwayatRincianTransaksi">Mode Urutan</label>
                        </div>
                        <div class="col-8">
                            <select name="OrderBy" id="OrderByRiwayatRincianTransaksi" class="form-control">
                                <option value="">Pilih</option>
                                <option value="nama_barang">Nama Barang</option>
                                <option value="kategori">Kategori</option>
                                <option value="tanggal">Tanggal</option>
                                <option value="status">Status</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4">
                            <label for="ShortByRiwayatRincianTransaksi">Tipe Urutan</label>
                        </div>
                        <div class="col-8">
                            <select name="ShortBy" id="ShortByRiwayatRincianTransaksi" class="form-control">
                                <option value="DESC">Z To A</option>
                                <option value="ASC">A To Z</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4">
                            <label for="keyword_by_riwayat_rincian_transaksi">Pencarian</label>
                        </div>
                        <div class="col-8">
                            <select name="keyword_by" id="keyword_by_riwayat_rincian_transaksi" class="form-control">
                                <option value="">Pilih</option>
                                <option value="nama_barang">Nama Barang</option>
                                <option value="kategori">Kategori</option>
                                <option value="tanggal">Tanggal</option>
                                <option value="status">Status</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4">
                            <label for="keyword_riwayat_rincian_transaksi">Kata Kunci</label>
                        </div>
                        <div class="col-8" id="FormFilterKeywordRiwayatRincianTransaksi">
                            <input type="text" name="keyword" id="keyword_riwayat_rincian_transaksi" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success btn-rounded">
                        <i class="bi bi-save"></i> Filter
                    </button>
                    <button type="button" class="btn btn-dark btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalExportRincian" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/Supplier/ProsesExportRiwayatRincianTransaksi.php" method="POST" id="ProsesExportRincian">
                <input type="hidden" name="id_supplier" id="put_id_supplier_for_export_rincian_transaksi">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-download"></i> Export Rincian Transaksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-4"><small>Nama Supplier</small></div>
                        <div class="col-8"><small class="text text-muted" id="put_nama_supplier_for_export_rincian"></small></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><small>Format</small></div>
                        <div class="col-8"><small class="text text-muted">Excel</small></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4">
                            <label for="periode_rincian_transaksi_1"><small>Periode Awal</small></label>
                        </div>
                        <div class="col-8">
                            <input type="date" class="form-control" name="periode_transaksi_1" id="periode_rincian_transaksi_1">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4">
                            <label for="periode_rincian_transaksi_2"><small>Periode Akhir</small></label>
                        </div>
                        <div class="col-8">
                            <input type="date" class="form-control" name="periode_transaksi_2" id="periode_rincian_transaksi_2">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12" id="NotifikasiExportRincian">
                            <!-- Notifikasi Export Rincian Transaksi Disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-success btn-rounded" id="ButtonExportRincian">
                        <i class="bi bi-download"></i> Download/Export
                    </button>
                    <button type="button" class="btn btn-dark btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
