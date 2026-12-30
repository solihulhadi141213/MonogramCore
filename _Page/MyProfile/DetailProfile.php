<?php
    // Fungsi bersama untuk menampilkan foto, detail, dan daftar izin
    include_once "_Page/Akses/_FungsiAkses.php";
?>
<div class="pagetitle">
    <h1>
        <a href="index.php?Page=MyProfile">
            <i class="bi bi-person-circle"></i> Profil Saya
        </a>
    </h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Profil Saya</li>
        </ol>
    </nav>
</div>
<section class="section dashboard">
    <div class="row">
        <!-- Card informasi pengguna, tingginya menjadi acuan card izin akses -->
        <div class="col-md-5 col-xxl-4 mb-3">
            <div class="card mb-0">
                <div class="card-header mb-3">
                    <b class="card-title">
                        <i class="bi bi-person"></i> Informasi Pengguna
                    </b>
                </div>
                <div class="card-body">
                    <?php
                        // Waktu akun (UTC) ditampilkan sesuai zona waktu pengguna
                        TampilFotoAkun($SessionGambar);
                        BarisDetail('Nama', Esc($SessionNama));
                        BarisDetail('Kontak', Esc($SessionKontakAkses ?: '-'));
                        BarisDetail('Email', Esc($SessionEmailAkses));
                        BarisDetail('Level Akses', Esc($SessionLevelAkses));
                        BarisDetail('Terdaftar', Esc(UtcKeLokal($SessionDatetimeDaftar, 'd/m/Y H:i T')));
                        BarisDetail('Diperbarui', Esc(UtcKeLokal($SessionDatetimeUpdate, 'd/m/Y H:i T')));
                    ?>
                    <ul class="list-group mt-4">
                        <li class="list-group-item">
                            <a href="javascript:void(0);" class="text-dark d-block" data-bs-toggle="modal" data-bs-target="#ModalUbahIdentitasProfil">
                                <i class="bi bi-pencil me-1 text-primary"></i> <small>Ubah Identitas</small>
                            </a>
                        </li>
                        <li class="list-group-item">
                            <a href="javascript:void(0);" class="text-dark d-block" data-bs-toggle="modal" data-bs-target="#ModalUbahFotoProfil">
                                <i class="bi bi-image me-1 text-primary"></i> <small>Ubah Foto Profil</small>
                            </a>
                        </li>
                        <li class="list-group-item">
                            <a href="javascript:void(0);" class="text-dark d-block" data-bs-toggle="modal" data-bs-target="#ModalUbahPasswordProfil">
                                <i class="bi bi-key me-1 text-primary"></i> <small>Ubah Password</small>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Card izin akses, isinya dapat digulir agar tingginya sama dengan card informasi -->
        <div class="col-md-7 col-xxl-8 mb-3 profil-izin">
            <div class="card mb-0 profil-izin__card">
                <div class="card-header mb-3">
                    <b class="card-title">
                        <i class="bi bi-list-check"></i> Izin Akses
                    </b>
                </div>
                <div class="card-body profil-izin__isi" tabindex="0" role="region" aria-label="Daftar izin akses">
                    <?php TampilDaftarFitur($Conn, FiturAkun($Conn, (int)$SessionIdAkses)); ?>
                </div>
            </div>
        </div>
    </div>
</section>
