<?php
    // Fungsi bersama untuk menampilkan foto, detail, dan daftar izin
    include_once "_Page/Akses/_FungsiAkses.php";

    // Jumlah izin yang dimiliki, seluruh fitur, dan seluruh aktivitas pengguna
    $FiturSaya   = FiturAkun($Conn, (int)$SessionIdAkses);
    $JumlahFitur = (int)$Conn->query("SELECT COUNT(*) AS jumlah FROM akses_fitur")->fetch_assoc()['jumlah'];
    $stmt = $Conn->prepare("SELECT COUNT(*) AS jumlah FROM log WHERE id_akses = ?");
    $stmt->execute([(int)$SessionIdAkses]);
    $TotalAktivitas = (int)$stmt->get_result()->fetch_assoc()['jumlah'];
    $stmt->close();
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
                        BarisDetail('Total Aktivitas', number_format($TotalAktivitas, 0, ',', '.') . ' aktivitas');
                    ?>
                </div>
                <div class="card-footer text-end">
                    <button type="button" class="btn btn-md btn-secondary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalUbahIdentitasProfil" title="Ubah Identitas" aria-label="Ubah Identitas">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button type="button" class="btn btn-md btn-secondary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalUbahFotoProfil" title="Ubah Foto Profil" aria-label="Ubah Foto Profil">
                        <i class="bi bi-image"></i>
                    </button>
                    <button type="button" class="btn btn-md btn-secondary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalUbahPasswordProfil" title="Ubah Password" aria-label="Ubah Password">
                        <i class="bi bi-key"></i>
                    </button>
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
                    <?php TampilDaftarFitur($Conn, $FiturSaya); ?>
                </div>
                <div class="card-footer">
                    <small class="text-muted"><?php echo count($FiturSaya) . ' dari ' . $JumlahFitur; ?> izin akses</small>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12" id="NotifikasiAktivitas"></div>
    </div>
    <div class="row">
        <!-- Card grafik aktivitas, tingginya menjadi acuan card daftar di sebelahnya -->
        <div class="col-md-8 mb-3">
            <div class="card mb-0">
                <div class="card-header mb-3 d-flex justify-content-between align-items-center">
                    <div>
                        <b class="card-title d-block">
                            <i class="bi bi-graph-up"></i> Grafik Aktivitas
                        </b>
                        <small class="text-muted label-periode">Loading...</small>
                    </div>
                    <button type="button" class="btn btn-md btn-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Pilih Periode Aktivitas">
                        <i class="bi bi-calendar"></i> Periode
                    </button>
                </div>
                <div class="card-body">
                    <div id="GrafikAktivitas" data-url-data="_Page/MyProfile/DataAktivitasProfil.php" data-url-tabel="_Page/MyProfile/TabelAktivitasProfil.php"></div>
                </div>
                <div class="card-footer">
                    <small class="text-muted jumlah-log">-</small>
                </div>
            </div>
        </div>

        <!-- Card daftar bulan atau tanggal; klik untuk membuka tabel aktivitas -->
        <div class="col-md-4 mb-3 profil-izin">
            <div class="card mb-0 profil-izin__card">
                <div class="card-header mb-3">
                    <b class="card-title d-block">
                        <i class="bi bi-calendar"></i> Aktivitas Per Periode
                    </b>
                    <small class="text-muted label-periode">Loading...</small>
                </div>
                <div class="card-body profil-izin__isi">
                    <div class="list-group list-group-flush daftar-aktivitas" id="DaftarPeriode"></div>
                </div>
                <div class="card-footer">
                    <small class="text-muted jumlah-log">-</small>
                </div>
            </div>
        </div>
    </div>
</section>
