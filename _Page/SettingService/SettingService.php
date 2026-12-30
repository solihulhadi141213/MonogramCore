<?php
    //Cek Aksesibilitas ke halaman ini
    $IjinAksesSaya=IjinAksesSaya($Conn,$SessionIdAkses,'Pengaturan Email Gateway');
    if($IjinAksesSaya!=="Ada"){
        include "_Page/Error/NoAccess.php";
    }else{
        // Ambil izin tiap aksi untuk menentukan tombol yang boleh ditampilkan.
        $IjinTambahEmail = IjinAksesSaya($Conn, $SessionIdAkses, 'Tambah Email Gateway') === 'Ada';
        $IjinUjiEmail    = IjinAksesSaya($Conn, $SessionIdAkses, 'Uji Email Gateway') === 'Ada';
?>
    <div class="pagetitle">
        <h1>
            <a href="index.php?Page=SettingEmail">
                <i class="bi bi-envelope"></i> Email Gateway
            </a>
        </h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Email Gateway</li>
            </ol>
        </nav>
    </div>
    <section class="section dashboard">
        <?php if (KunciEnkripsiEmail() === '') { ?>
            <!-- Peringatan jika kunci enkripsi belum dibuat -->
            <div class="alert alert-warning mb-3" role="alert">
                <small>Kunci enkripsi email belum tersedia. Jalankan <b>php install.php</b> agar pengaturan dapat disimpan.</small>
            </div>
        <?php } ?>
        <div class="row">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header">
                        <div class="row">
                            <div class="col-md-12 text-end mb-2">
                                <?php if ($IjinUjiEmail) { ?>
                                    <a class="btn btn-md btn-secondary btn-floating" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false" title="Opsi Lanjutan">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                                        <li class="dropdown-header text-start">
                                            <h6>Option</h6>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalUjiEmail">
                                                <i class="bi bi-send"></i> Kirim Email Uji
                                            </a>
                                        </li>
                                    </ul>
                                <?php } ?>
                                <button type="button" class="btn btn-md btn-outline-dark btn-floating" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter Pengaturan Email">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if ($IjinTambahEmail) { ?>
                                    <button type="button" class="btn btn-md btn-primary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalTambahEmail" title="Tambah Pengaturan Email">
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
                                            <td align="left"><b>Email</b></td>
                                            <td align="left"><b>Nama Pengirim</b></td>
                                            <td align="left"><b>Provider</b></td>
                                            <td align="left"><b>Status</b></td>
                                            <td align="center"><b>Opsi</b></td>
                                        </tr>
                                    </thead>
                                    <tbody id="TabelSettingEmail">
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
                                <small id="page_info">
                                    Page 1 Of 1
                                </small>
                            </div>
                            <div class="col-6 text-end">
                                <button type="button" class="btn btn-md btn-info btn-floating" id="prev_button" disabled>
                                    <i class="bi bi-chevron-left"></i>
                                </button>
                                <button type="button" class="btn btn-md btn-info btn-floating" id="next_button" disabled>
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
