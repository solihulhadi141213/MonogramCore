<?php
    // Periksa izin membuka halaman ini
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Daftar Penjualan') !== 'Ada') {
        include "_Page/Error/NoAccess.php";
        return;
    }

    include_once "_Page/Akses/_FungsiAkses.php";

    // Tombol tindakan dan halaman detail hanya tersedia untuk pengguna yang berizin
    $IjinDetail     = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Penjualan') === 'Ada';
    $IjinTambah     = IjinAksesSaya($Conn, $SessionIdAkses, 'Tambah Penjualan') === 'Ada';
    $IjinEdit       = IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Penjualan') === 'Ada';
    $IjinRetur      = IjinAksesSaya($Conn, $SessionIdAkses, 'Retur Penjualan') === 'Ada';
    $IjinCetak      = IjinAksesSaya($Conn, $SessionIdAkses, 'Cetak Invoice') === 'Ada';
    $IjinExport     = IjinAksesSaya($Conn, $SessionIdAkses, 'Export Penjualan') === 'Ada';
    $IjinPengaturan = IjinAksesSaya($Conn, $SessionIdAkses, 'Pengaturan Penjualan') === 'Ada';
?>
    <div class="pagetitle">
        <h1>
            <a href="index.php?Page=Penjualan" class="kembali-ke-daftar">
                <i class="bi bi-cart-check"></i> Penjualan
            </a>
        </h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Penjualan</li>
            </ol>
        </nav>
    </div>
    <!-- Halaman daftar penjualan dan retur penjualan -->
    <section class="section dashboard halaman-penjualan" id="HalamanDaftarPenjualan">
        <div class="row">
            <div class="col-md-12">
                <div class="alert alert-info alert-dismissible fade show mb-3" role="alert">
                    <small>
                        Halaman ini menampilkan transaksi penjualan dan retur penjualan beserta pembayaran dan piutangnya. Klik kode untuk melihat detail transaksi.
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
                                <?php if ($IjinPengaturan) { ?>
                                    <button type="button" class="btn btn-md btn-secondary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalPengaturanPenjualan" title="Pengaturan PPN">
                                        <i class="bi bi-gear"></i>
                                    </button>
                                <?php } ?>
                                <?php if ($IjinDetail) { ?>
                                    <button type="button" class="btn btn-md btn-secondary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalPemeriksaanPenjualan" title="Pemeriksaan Data">
                                        <i class="bi bi-clipboard-check"></i>
                                    </button>
                                <?php } ?>
                                <?php if ($IjinExport) { ?>
                                    <button type="button" class="btn btn-md btn-secondary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalExportPenjualan" title="Export Penjualan">
                                        <i class="bi bi-cloud-arrow-down"></i>
                                    </button>
                                <?php } ?>
                                <button type="button" class="btn btn-md btn-outline-dark btn-floating" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter Data Penjualan">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if ($IjinTambah || $IjinRetur) { ?>
                                    <button type="button" class="btn btn-md btn-primary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalPilihPenjualan" title="Tambah Transaksi">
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
                                            <td align="left"><b>Member</b></td>
                                            <td align="right"><b>Jumlah</b></td>
                                            <td align="right"><b>Pembayaran</b></td>
                                            <td align="right"><b>Selisih</b></td>
                                            <td align="left"><b>Status</b></td>
                                            <td align="center"><b>Opsi</b></td>
                                        </tr>
                                    </thead>
                                    <tbody id="TabelPenjualan">
                                        <tr>
                                            <td colspan="9" class="text-center">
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
    <!-- Halaman tambah dan edit penjualan: rincian barang di atas, pembayaran di bawah -->
    <section class="section dashboard halaman-penjualan d-none" id="HalamanTambahPenjualan">
        <div class="row">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header mb-3">
                        <div class="row">
                            <div class="col-8 mb-2">
                                <b class="card-title"><i class="bi bi-cart-plus"></i> <span id="JudulFormPenjualan">Tambah Penjualan</span></b>
                            </div>
                            <div class="col-4 text-end mb-2">
                                <button type="button" class="btn btn-md btn-dark btn-floating kembali-ke-daftar" title="Kembali Ke Daftar Penjualan">
                                    <i class="bi bi-chevron-left"></i>
                                </button>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <form action="javascript:void(0);" id="ScanPenjualan" autocomplete="off">
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="kode_barang" id="KodeScanPenjualan" maxlength="50" placeholder="Scan / Ketik Kode Barang" aria-label="Scan atau ketik kode barang" required>
                                        <button type="submit" class="btn btn-outline-dark" title="Tambahkan Barang">
                                            <i class="bi bi-upc-scan"></i>
                                        </button>
                                    </div>
                                </form>
                            </div>
                            <div class="col-md-6 text-end mb-2">
                                <button type="button" class="btn btn-md btn-primary" id="TambahRincianPenjualan">
                                    <i class="bi bi-plus"></i> Tambah Rincian
                                </button>
                            </div>
                        </div>
                        <div id="NotifikasiScanPenjualan">
                            <!-- Pesan scan dan perubahan rincian muncul disini -->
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
                                <tbody id="TabelKeranjangPenjualan">
                                    <!-- Rincian dimuat melalui AJAX -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <form action="javascript:void(0);" id="ProsesTambahPenjualan" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?php echo TokenCsrf(); ?>">
                    <div class="card">
                        <div class="card-header mb-3">
                            <b class="card-title"><i class="bi bi-cash-stack"></i> Pembayaran</b>
                        </div>
                        <div class="card-body">
                            <div id="FormTambahPenjualan">
                                <!-- Isian pembayaran dimuat melalui AJAX -->
                            </div>
                            <div class="row">
                                <div class="col-md-12" id="NotifikasiTambahPenjualan">
                                    <!-- Notifikasi proses muncul disini -->
                                </div>
                            </div>
                        </div>
                        <div class="card-footer text-end">
                            <button type="submit" class="btn btn-md btn-primary" id="SimpanPenjualan" disabled>
                                <i class="bi bi-save"></i> Simpan
                            </button>
                            <button type="button" class="btn btn-md btn-outline-danger" data-bs-toggle="modal" data-bs-target="#ModalResetPenjualan">
                                <i class="bi bi-arrow-counterclockwise"></i> Reset
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>
    <?php } ?>

    <?php if ($IjinDetail) { ?>
    <!-- Halaman detail satu transaksi, ditampilkan bergantian dengan daftar tanpa memuat ulang halaman -->
    <section class="section dashboard halaman-penjualan d-none" id="HalamanDetailPenjualan">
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
                                    <button type="button" class="btn btn-md btn-outline-dark btn-floating cetak-nota-simple" title="Cetak Nota Simple">
                                        <i class="bi bi-receipt"></i>
                                    </button>
                                    <button type="button" class="btn btn-md btn-outline-dark btn-floating cetak-nota-besar" title="Cetak Nota Besar">
                                        <i class="bi bi-printer"></i>
                                    </button>
                                <?php } ?>
                                <button type="button" class="btn btn-md btn-dark btn-floating kembali-ke-daftar" title="Kembali Ke Daftar Penjualan">
                                    <i class="bi bi-chevron-left"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body" id="DetailPenjualan">
                        <!-- Isi detail dimuat melalui AJAX -->
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php } ?>
