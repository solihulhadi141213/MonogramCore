<?php
    // Periksa izin membuka halaman ini
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Daftar Mutasi Kas') !== 'Ada') {
        include "_Page/Error/NoAccess.php";
        return;
    }

    // Tombol tindakan hanya tampil untuk pengguna yang berizin
    $IjinTambah = IjinAksesSaya($Conn, $SessionIdAkses, 'Tambah Mutasi Kas') === 'Ada';
    $IjinExport = IjinAksesSaya($Conn, $SessionIdAkses, 'Export Mutasi Kas') === 'Ada';
?>
    <div class="pagetitle">
        <h1>
            <a href="index.php?Page=MutasiKas">
                <i class="bi bi-arrow-left-right"></i> Mutasi Kas
            </a>
        </h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Mutasi Kas</li>
            </ol>
        </nav>
    </div>
    <section class="section dashboard">
        <div class="row">
            <div class="col-md-12">
                <div class="alert alert-info alert-dismissible fade show mb-3" role="alert">
                    <small>
                        Halaman ini mencatat pemindahan uang dari satu kas ke kas lainnya beserta biaya transfernya. Saldo awal kas juga dicatat di sini.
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
                                <?php if ($IjinExport) { ?>
                                    <button type="button" class="btn btn-md btn-secondary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalExportMutasiKas" title="Export Mutasi Kas">
                                        <i class="bi bi-cloud-arrow-down"></i>
                                    </button>
                                <?php } ?>
                                <button type="button" class="btn btn-md btn-outline-dark btn-floating" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter Data Mutasi Kas">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if ($IjinTambah) { ?>
                                    <button type="button" class="btn btn-md btn-primary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalTambahMutasiKas" title="Tambah Mutasi Kas">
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
                                            <td align="left"><b>Kode</b></td>
                                            <td align="left"><b>Tanggal</b></td>
                                            <td align="left"><b>Kas Asal</b></td>
                                            <td align="left"><b>Kas Tujuan</b></td>
                                            <td align="right"><b>Nominal</b></td>
                                            <td align="right"><b>Biaya</b></td>
                                            <td align="left"><b>Metode</b></td>
                                            <td align="center"><b>Opsi</b></td>
                                        </tr>
                                    </thead>
                                    <tbody id="TabelMutasiKas">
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
