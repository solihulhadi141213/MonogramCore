<?php
    //Cek Aksesibilitas ke halaman ini
    $IjinAksesSaya=IjinAksesSaya($Conn,$SessionIdAkses,'Daftar Member');
    if($IjinAksesSaya!=="Ada"){
        include "_Page/Error/NoAccess.php";
    }else{
        // Ambil izin tiap aksi untuk menentukan tombol yang boleh ditampilkan.
        $IjinTambahMember = IjinAksesSaya($Conn, $SessionIdAkses, 'Tambah Member') === 'Ada';
        $IjinImportMember = IjinAksesSaya($Conn, $SessionIdAkses, 'Import Member') === 'Ada';
        $IjinExportMember = IjinAksesSaya($Conn, $SessionIdAkses, 'Export Member') === 'Ada';
?>
    <div class="pagetitle">
        <h1>
            <a href="index.php?Page=Anggota">
                <i class="bi bi-people"></i> Member
            </a>
        </h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Member</li>
            </ol>
        </nav>
    </div>
    <section class="section dashboard">
        <div class="row">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header">
                        <form action="javascript:void(0);" id="ProsesBatas">
                            <div class="row">
                                <div class="col-md-12 text-end mb-2">
                                    <?php if ($IjinExportMember || $IjinImportMember) { ?>
                                        <a class="btn btn-md btn-secondary btn-floating" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false" title="Opsi Lanjutan">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </a>
                                        <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                                            <li class="dropdown-header text-start">
                                                <h6>Option</h6>
                                            </li>
                                        <?php if ($IjinExportMember) { ?>
                                            <li>
                                                <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalExport">
                                                    <i class="bi bi-cloud-arrow-down"></i> Export
                                                </a>
                                            </li>
                                        <?php } ?>
                                        <?php if ($IjinImportMember) { ?>
                                            <li>
                                                <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalImport">
                                                    <i class="bi bi-download"></i> Import
                                                </a>
                                            </li>
                                        <?php } ?>
                                        </ul>
                                    <?php } ?>
                                    <button type="button" class="btn btn-md btn-outline-dark btn-floating" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter Data Member">
                                        <i class="bi bi-search"></i>
                                    </button>
                                    <?php if ($IjinTambahMember) { ?>
                                        <button type="button" class="btn btn-md btn-primary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalTambahAnggota" title="Tambah Data Member Baru">
                                            <i class="bi bi-plus"></i>
                                        </button>
                                    <?php } ?>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <td align="center"><b>No</b></td>
                                            <td align="left"><b>Nama</b></td>
                                            <td align="left"><b>Kontak</b></td>
                                            <td align="left"><b>Email</b></td>
                                            <td align="left"><b>Terdaftar</b></td>
                                            <td align="center"><b>Opsi</b></td>
                                        </tr>
                                    </thead>
                                    <tbody id="TabelAnggota">
                                        <tr>
                                            <td colspan ="6" class="text-center">
                                                <span class="text-danger">
                                                    Tidak Ada Data Yang Ditampilkan!
                                                </span>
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
