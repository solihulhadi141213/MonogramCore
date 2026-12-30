<?php
    // Periksa izin membuka halaman ini
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Daftar Fitur Akses') !== "Ada") {
        include "_Page/Error/NoAccess.php";
    } else {
        // Tombol tambah hanya tampil untuk pengguna yang berizin
        $IjinTambah = IjinAksesSaya($Conn, $SessionIdAkses, 'Creat Fitur Akses') === 'Ada';
?>
    <div class="pagetitle">
        <h1>
            <a href="index.php?Page=AksesFitur">
                <i class="bi bi-app"></i> Fitur Aplikasi
            </a>
        </h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Fitur Aplikasi</li>
            </ol>
        </nav>
    </div>
    <section class="section dashboard">
        <div class="row">
            <div class="col-md-12">
                <div class="alert alert-warning alert-dismissible fade show mb-3" role="alert">
                    <small>
                        Halaman ini mengelola daftar fitur yang dipakai untuk memetakan izin akses pengguna. Kode fitur diperiksa langsung oleh aplikasi, sehingga mengubah atau menghapusnya dapat memengaruhi akses pengguna.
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
                                <button type="button" class="btn btn-md btn-outline-dark btn-floating" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter Data Fitur Aplikasi">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if ($IjinTambah) { ?>
                                    <button type="button" class="btn btn-md btn-primary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalTambahFitur" title="Tambah Fitur Aplikasi">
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
                                            <td align="left"><b>Kategori</b></td>
                                            <td align="left"><b>Fitur</b></td>
                                            <td align="left"><b>Kode</b></td>
                                            <td align="left"><b>Pengguna</b></td>
                                            <td align="center"><b>Opsi</b></td>
                                        </tr>
                                    </thead>
                                    <tbody id="MenampilkanTabelFitur">
                                        <tr>
                                            <td colspan="6" class="text-center">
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
<?php } ?>
