<?php
    // Periksa izin membuka halaman ini
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Pengaturan Kredensial Google') !== 'Ada') {
        include "_Page/Error/NoAccess.php";
        return;
    }

    // Tombol tindakan hanya tampil untuk pengguna yang berizin
    $IjinTambah = IjinAksesSaya($Conn, $SessionIdAkses, 'Tambah Kredensial Google') === 'Ada';

    // Alamat callback yang harus didaftarkan pada Google Cloud Console
    include_once "_Page/Akses/_FungsiAkses.php";
    include "_Config/SettingGoogle.php";
?>
    <div class="pagetitle">
        <h1>
            <a href="index.php?Page=SettingGoogle">
                <i class="bi bi-google"></i> Kredensial Google
            </a>
        </h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Kredensial Google</li>
            </ol>
        </nav>
    </div>
    <section class="section dashboard">
        <div class="row">
            <div class="col-md-12">
                <?php if (KunciEnkripsiEmail() === '') { ?>
                    <div class="alert alert-warning mb-3" role="alert">
                        <small>Kunci enkripsi belum tersedia. Jalankan <b>php install.php</b> agar client secret dapat disimpan.</small>
                    </div>
                <?php } ?>
                <?php if ($google_redirect_uri === '') { ?>
                    <div class="alert alert-warning mb-3" role="alert">
                        <small>Base URL pada Pengaturan Umum belum diisi dengan benar, sehingga login dengan Google belum dapat digunakan.</small>
                    </div>
                <?php } else { ?>
                    <div class="alert alert-info alert-dismissible fade show mb-3" role="alert">
                        <small>
                            Kredensial yang aktif dipakai untuk tombol Login dengan Google. Daftarkan alamat berikut sebagai <b>Authorized redirect URI</b> pada Google Cloud Console:<br>
                            <b class="text-break"><?php echo Esc($google_redirect_uri); ?></b>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </small>
                    </div>
                <?php } ?>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header">
                        <div class="row">
                            <div class="col-md-12 text-end mb-2">
                                <button type="button" class="btn btn-md btn-outline-dark btn-floating" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter Data Kredensial Google">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if ($IjinTambah) { ?>
                                    <button type="button" class="btn btn-md btn-primary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalTambahSettingGoogle" title="Tambah Kredensial Google">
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
                                            <td align="left"><b>Nama Pengaturan</b></td>
                                            <td align="left"><b>Client ID</b></td>
                                            <td align="left"><b>Status</b></td>
                                            <td align="center"><b>Opsi</b></td>
                                        </tr>
                                    </thead>
                                    <tbody id="TabelSettingGoogle">
                                        <tr>
                                            <td colspan="5" class="text-center">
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
