<?php
    // Periksa izin membuka halaman ini
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Daftar Stok Opname') !== 'Ada') {
        include "_Page/Error/NoAccess.php";
        return;
    }

    // Tombol tindakan hanya tampil untuk pengguna yang berizin
    $IjinTambah  = IjinAksesSaya($Conn, $SessionIdAkses, 'Tambah Stok Opname') === 'Ada';
    $IjinEdit    = IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Stok Opname') === 'Ada';
    $IjinSelesai = IjinAksesSaya($Conn, $SessionIdAkses, 'Selesaikan Stok Opname') === 'Ada';
    $IjinExport  = IjinAksesSaya($Conn, $SessionIdAkses, 'Export Stok Opname') === 'Ada';

    // Harga pokok dan nilai selisih memerlukan izin khusus
    $IjinHarga   = IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') === 'Ada';
?>
    <div class="pagetitle">
        <h1>
            <a href="index.php?Page=StockOpename">
                <i class="bi bi-clipboard-check"></i> Stok Opname
            </a>
        </h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Stok Opname</li>
            </ol>
        </nav>
    </div>
    <!-- Bagian 1: daftar sesi stok opname -->
    <section class="section dashboard" id="HalamanSesiOpname">
        <div class="row">
            <div class="col-md-12">
                <div class="alert alert-info alert-dismissible fade show mb-3" role="alert">
                    <small>
                        Halaman ini mengelola sesi pemeriksaan stok barang. Klik tanggal untuk melihat detail sesi. Hanya satu sesi yang dapat berjalan dalam satu waktu.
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
                                <button type="button" class="btn btn-md btn-outline-dark btn-floating" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter Data Stok Opname">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if ($IjinTambah) { ?>
                                    <button type="button" class="btn btn-md btn-primary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalTambahSesiOpname" title="Tambah Sesi Stok Opname">
                                        <i class="bi bi-plus"></i>
                                    </button>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <td align="center"><b>No</b></td>
                                            <td align="left"><b>Tanggal</b></td>
                                            <td align="right"><b>Jumlah Item</b></td>
                                            <?php if ($IjinHarga) { ?>
                                                <td align="right"><b>Kelebihan</b></td>
                                                <td align="right"><b>Kekurangan</b></td>
                                            <?php } ?>
                                            <td align="left"><b>Status</b></td>
                                            <td align="center"><b>Opsi</b></td>
                                        </tr>
                                    </thead>
                                    <tbody id="TabelSesiOpname">
                                        <tr>
                                            <td colspan="<?php echo $IjinHarga ? 7 : 5; ?>" class="text-center">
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

    <!-- Bagian 2: rincian satu sesi, ditampilkan bergantian dengan daftar sesi tanpa memuat ulang halaman -->
    <section class="section dashboard d-none" id="HalamanRincianOpname">
        <div class="row">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header mb-3">
                        <div class="row">
                            <div class="col-8 mb-2">
                                <b class="card-title"><i class="bi bi-info-circle"></i> Detail Sesi Stok Opname</b>
                            </div>
                            <div class="col-4 text-end mb-2">
                                <?php if ($IjinSelesai) { ?>
                                    <button type="button" class="btn btn-md btn-success btn-floating pilih-sesi sesi-berjalan d-none" id="SelesaikanSesi" data-bs-toggle="modal" data-bs-target="#ModalSelesaikanSesiOpname" title="Selesaikan Sesi">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                <?php } ?>
                                <button type="button" class="btn btn-md btn-dark btn-floating" id="KembaliKeSesi" title="Kembali Ke Daftar Sesi">
                                    <i class="bi bi-chevron-left"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-12" id="DetailSesiOpname">
                                <!-- Informasi sesi dimuat melalui AJAX -->
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <div class="row">
                            <div class="col-7 col-md-6 mb-2">
                                <?php if ($IjinEdit) { ?>
                                    <form action="javascript:void(0);" id="ScanBarangOpname" class="sesi-berjalan d-none" autocomplete="off">
                                        <div class="input-group">
                                            <input type="text" class="form-control" name="kode_barang" id="ScanKodeBarang" maxlength="100" placeholder="Scan / Ketik Kode Barang" aria-label="Scan atau ketik kode barang" required>
                                            <button type="submit" class="btn btn-outline-dark" title="Buka Form Hasil Hitung">
                                                <i class="bi bi-upc-scan"></i>
                                            </button>
                                        </div>
                                        <div id="NotifikasiScanBarang">
                                            <!-- Pesan kode tidak ditemukan muncul disini -->
                                        </div>
                                    </form>
                                <?php } ?>
                            </div>
                            <div class="col-5 col-md-6 text-end mb-2">
                                <button type="button" class="btn btn-md btn-outline-dark btn-floating" data-bs-toggle="modal" data-bs-target="#ModalFilterRincian" title="Filter Rincian Stok Opname">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if ($IjinExport || $IjinEdit) { ?>
                                    <button type="button" class="btn btn-md btn-outline-secondary btn-floating<?php echo $IjinExport ? '' : ' sesi-berjalan d-none'; ?>" data-bs-toggle="dropdown" aria-expanded="false" title="Opsi Lainnya">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                                        <li class="dropdown-header text-start">
                                            <h6>Option</h6>
                                        </li>
                                        <?php if ($IjinExport) { ?>
                                            <li>
                                                <a class="dropdown-item pilih-sesi" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalExportRincianOpname">
                                                    <i class="bi bi-cloud-arrow-down"></i> Export
                                                </a>
                                            </li>
                                            <li class="sesi-berjalan d-none">
                                                <a class="dropdown-item pilih-sesi" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalLembarHitungOpname">
                                                    <i class="bi bi-printer"></i> Lembar Hitung
                                                </a>
                                            </li>
                                        <?php } ?>
                                        <?php if ($IjinEdit) { ?>
                                            <li class="sesi-berjalan d-none">
                                                <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalImportHitungOpname">
                                                    <i class="bi bi-download"></i> Import
                                                </a>
                                            </li>
                                        <?php } ?>
                                    </ul>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <td align="center"><b>No</b></td>
                                            <td align="left"><b>Kode</b></td>
                                            <td align="left"><b>Barang</b></td>
                                            <?php if ($IjinHarga) { ?>
                                                <td align="right"><b>Harga</b></td>
                                            <?php } ?>
                                            <td align="right"><b>Stock Awal</b></td>
                                            <td align="right"><b>Stock Akhir</b></td>
                                            <td align="right"><b>Selisih</b></td>
                                            <?php if ($IjinHarga) { ?>
                                                <td align="right"><b>Jumlah</b></td>
                                            <?php } ?>
                                            <td align="center"><b>Opsi</b></td>
                                        </tr>
                                    </thead>
                                    <tbody id="TabelRincianOpname">
                                        <!-- Rincian barang dimuat melalui AJAX saat sesi dibuka -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div class="row">
                            <div class="col-6">
                                <small id="page_info_rincian">Page 1 Of 1</small>
                            </div>
                            <div class="col-6 text-end">
                                <button type="button" class="btn btn-md btn-info btn-floating" id="prev_button_rincian" title="Halaman Sebelumnya" disabled>
                                    <i class="bi bi-chevron-left"></i>
                                </button>
                                <button type="button" class="btn btn-md btn-info btn-floating" id="next_button_rincian" title="Halaman Berikutnya" disabled>
                                    <i class="bi bi-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
