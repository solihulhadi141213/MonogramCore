<?php
    // Periksa izin membuka halaman ini
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Daftar Master Barang') !== 'Ada') {
        include "_Page/Error/NoAccess.php";
        return;
    }

    // Tombol tindakan hanya tampil untuk pengguna yang berizin
    $IjinTambah = IjinAksesSaya($Conn, $SessionIdAkses, 'Tambah Barang') === 'Ada';
    $IjinLabel  = IjinAksesSaya($Conn, $SessionIdAkses, 'Cetak Label Barang') === 'Ada';
    $IjinExport = IjinAksesSaya($Conn, $SessionIdAkses, 'Export Barang') === 'Ada';
    $IjinImport = IjinAksesSaya($Conn, $SessionIdAkses, 'Import Barang') === 'Ada';
    $IjinHarga  = IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') === 'Ada';
?>
    <div class="pagetitle">
        <h1>
            <a href="index.php?Page=Barang">
                <i class="bi bi-box"></i> Barang
            </a>
        </h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Barang</li>
            </ol>
        </nav>
    </div>
    <section class="section dashboard">
        <div class="row">
            <div class="col-md-12">
                <div class="alert alert-info alert-dismissible fade show mb-3" role="alert">
                    <small>
                        Halaman ini mengelola data barang beserta satuan, stok, dan harga jual untuk setiap kategori harga. Klik nama barang untuk melihat detail.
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
                                <?php if ($IjinExport || $IjinImport || $IjinLabel) { ?>
                                    <a class="btn btn-md btn-secondary btn-floating" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false" title="Opsi Lanjutan">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                                        <li class="dropdown-header text-start">
                                            <h6>Option</h6>
                                        </li>
                                        <?php if ($IjinExport) { ?>
                                            <li>
                                                <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalExportBarang">
                                                    <i class="bi bi-cloud-arrow-down"></i> Export
                                                </a>
                                            </li>
                                        <?php } ?>
                                        <?php if ($IjinImport) { ?>
                                            <li>
                                                <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalImportBarang">
                                                    <i class="bi bi-download"></i> Import
                                                </a>
                                            </li>
                                        <?php } ?>
                                        <?php if ($IjinLabel) { ?>
                                            <li>
                                                <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalCetakLabel">
                                                    <i class="bi bi-upc-scan"></i> Cetak Label
                                                </a>
                                            </li>
                                        <?php } ?>
                                    </ul>
                                <?php } ?>
                                <button type="button" class="btn btn-md btn-outline-dark btn-floating" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter Data Barang">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if ($IjinTambah) { ?>
                                    <button type="button" class="btn btn-md btn-primary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalTambahBarang" title="Tambah Barang">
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
                                            <td align="center"><b>Image</b></td>
                                            <td align="left"><b>Nama Barang</b></td>
                                            <td align="left"><b>Kode</b></td>
                                            <td align="left"><b>Kategori</b></td>
                                            <td align="right"><b>Stok</b></td>
                                            <td align="left"><b>Satuan</b></td>
                                            <?php if ($IjinHarga) { ?>
                                                <td align="right" class="text-nowrap"><b>Harga Pokok</b></td>
                                            <?php } ?>
                                            <td align="center"><b>Opsi</b></td>
                                        </tr>
                                    </thead>
                                    <tbody id="TabelBarang">
                                        <tr>
                                            <td colspan="<?php echo $IjinHarga ? 9 : 8; ?>" class="text-center">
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
