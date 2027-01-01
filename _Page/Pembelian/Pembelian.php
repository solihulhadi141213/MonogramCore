<?php
    // Periksa izin membuka halaman ini
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Daftar Pembelian') !== 'Ada') {
        include "_Page/Error/NoAccess.php";
        return;
    }

    include_once "_Page/Akses/_FungsiAkses.php";

    // Tombol tambah dan halaman detail hanya tersedia untuk pengguna yang berizin
    $IjinDetail = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Pembelian') === 'Ada';
    $IjinTambah = IjinAksesSaya($Conn, $SessionIdAkses, 'Tambah Pembelian') === 'Ada';
    $IjinRetur  = IjinAksesSaya($Conn, $SessionIdAkses, 'Retur Pembelian') === 'Ada';
    $IjinCetak  = IjinAksesSaya($Conn, $SessionIdAkses, 'Cetak Pembelian') === 'Ada';
    $IjinExport = IjinAksesSaya($Conn, $SessionIdAkses, 'Export Pembelian') === 'Ada';
    $IjinEdit   = IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Pembelian') === 'Ada';
?>
    <div class="pagetitle d-flex justify-content-between align-items-start gap-3">
        <div>
            <h1>
                <a href="index.php?Page=Pembelian" class="kembali-ke-daftar">
                    <i class="bi bi-bag-plus"></i> Pembelian
                </a>
            </h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Pembelian</li>
                </ol>
            </nav>
        </div>
        <?php if ($IjinTambah || $IjinEdit) { ?>
            <button type="button" class="btn btn-md btn-dark btn-floating kembali-ke-daftar d-none" id="KembaliDariFormPembelian" title="Kembali Ke Daftar Pembelian">
                <i class="bi bi-chevron-left"></i>
            </button>
        <?php } ?>
    </div>
    <!-- Halaman daftar pembelian dan retur pembelian -->
    <section class="section dashboard halaman-pembelian" id="HalamanDaftarPembelian">
        <div class="row">
            <div class="col-md-12">
                <div class="alert alert-info alert-dismissible fade show mb-3" role="alert">
                    <small>
                        Halaman ini menampilkan transaksi pembelian dan retur pembelian beserta pembayaran dan utangnya. Klik kode untuk melihat detail transaksi.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </small>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header">
                        <div class="row">
                            <div class="col-md-12 text-end mb-2">
                                <?php if ($IjinDetail) { ?>
                                    <button type="button" class="btn btn-md btn-secondary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalPemeriksaanPembelian" title="Pemeriksaan Data">
                                        <i class="bi bi-clipboard-check"></i>
                                    </button>
                                <?php } ?>
                                <?php if ($IjinExport) { ?>
                                    <button type="button" class="btn btn-md btn-secondary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalExportPembelian" title="Export Pembelian">
                                        <i class="bi bi-cloud-arrow-down"></i>
                                    </button>
                                <?php } ?>
                                <button type="button" class="btn btn-md btn-outline-dark btn-floating" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter Data Pembelian">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if ($IjinTambah || $IjinRetur) { ?>
                                    <button type="button" class="btn btn-md btn-primary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalPilihPembelian" title="Tambah Transaksi">
                                        <i class="bi bi-plus"></i>
                                    </button>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                        <tr>
                                            <td align="center"><b>No</b></td>
                                            <td align="left"><b>Kode</b></td>
                                            <td align="left"><b>Tanggal &amp; Jam</b></td>
                                            <td align="left"><b>Transaksi</b></td>
                                            <td align="left"><b>Supplier</b></td>
                                            <td align="right"><b>Jumlah</b></td>
                                            <td align="right"><b>Pembayaran</b></td>
                                            <td align="right"><b>Selisih</b></td>
                                            <td align="left"><b>Status</b></td>
                                            <td align="center"><b>Opsi</b></td>
                                        </tr>
                                    </thead>
                                    <tbody id="TabelPembelian">
                                        <tr>
                                            <td colspan="10" class="text-center">
                                                <span class="text-danger">Tidak Ada Data Yang Ditampilkan!</span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div class="row">
                            <div class="col-6">
                                <small id="page_info">Page 1 Of 1</small>
                            </div>
                            <div class="col-6 text-end">
                                <button type="button" class="btn btn-md btn-info btn-floating" id="prev_button" title="Halaman Sebelumnya" disabled>
                                    <i class="bi bi-chevron-left"></i>
                                </button>
                                <button type="button" class="btn btn-md btn-info btn-floating" id="next_button" title="Halaman Berikutnya" disabled>
                                    <i class="bi bi-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php if ($IjinTambah || $IjinEdit) { ?>
    <!-- Halaman tambah dan edit pembelian: rincian barang di atas, informasi transaksi dan pembayaran di bawah -->
    <section class="section dashboard halaman-pembelian d-none" id="HalamanTambahPembelian">
        <div class="row">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header mb-3">
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <div class="card-title d-inline"><i class="bi bi-bag-plus"></i> <div class="d-inline" id="JudulFormPembelian">Tambah Pembelian</div></div>
                            </div>
                            <div class="col-md-6 text-end mb-2">
                                <button type="button" class="btn btn-md btn-outline-dark" id="BukaScanPembelian" data-bs-toggle="modal" data-bs-target="#ModalScanPembelian">
                                    <i class="bi bi-upc-scan"></i> Scan
                                </button>
                                <button type="button" class="btn btn-md btn-primary" id="TambahRincianPembelian">
                                    <i class="bi bi-plus"></i> Tambah Rincian
                                </button>
                            </div>
                        </div>
                        <div id="NotifikasiScanPembelian">
                            <!-- Pesan perubahan rincian muncul disini -->
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle">
                                <thead>
                                    <tr>
                                        <td align="center"><b>No</b></td>
                                        <td align="left"><b>Kode Barang</b></td>
                                        <td align="left"><b>Nama Barang</b></td>
                                        <td align="right"><b>Harga</b></td>
                                        <td align="right"><b>QTY</b></td>
                                        <td align="right"><b>Subtotal</b></td>
                                        <td align="right"><b>Diskon</b></td>
                                        <td align="right"><b>Jumlah</b></td>
                                        <td align="center"><b>Opsi</b></td>
                                    </tr>
                                </thead>
                                <tbody id="TabelKeranjangPembelian">
                                    <!-- Rincian dimuat melalui AJAX -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer text-end">
                        Total Rincian <b class="fs-5 ms-2 total-rincian-pembelian">Rp 0</b>
                    </div>
                </div>
                <form action="javascript:void(0);" id="ProsesTambahPembelian" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?php echo TokenCsrf(); ?>">
                    <div id="FormTambahPembelian">
                        <!-- Card informasi transaksi dan pembayaran dimuat melalui AJAX -->
                    </div>
                </form>
            </div>
        </div>
    </section>
    <?php } ?>

    <?php if ($IjinDetail) { ?>
    <!-- Halaman detail satu transaksi, ditampilkan bergantian dengan daftar tanpa memuat ulang halaman -->
    <section class="section dashboard halaman-pembelian d-none" id="HalamanDetailPembelian">
        <div class="row">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header mb-3">
                        <div class="row">
                            <div class="col-8 mb-2">
                                <b class="card-title"><i class="bi bi-info-circle"></i> Detail Transaksi</b>
                            </div>
                            <div class="col-4 text-end mb-2">
                                <?php if ($IjinCetak) { ?>
                                    <button type="button" class="btn btn-md btn-outline-dark btn-floating cetak-nota-pembelian" title="Cetak Nota">
                                        <i class="bi bi-printer"></i>
                                    </button>
                                <?php } ?>
                                <button type="button" class="btn btn-md btn-dark btn-floating kembali-ke-daftar" title="Kembali Ke Daftar Pembelian">
                                    <i class="bi bi-chevron-left"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body" id="DetailPembelian">
                        <!-- Isi detail dimuat melalui AJAX -->
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php } ?>
