<?php
    // Periksa izin membuka halaman ini
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Log Aktivitas') !== 'Ada') {
        include "_Page/Error/NoAccess.php";
        return;
    }

    // Tiga card daftar memiliki susunan yang sama; isinya dimuat oleh Aktivitas.js
    $DaftarCard = ['DaftarPeriode' => 'Log Aktivitas By Periode', 'DaftarUser' => 'Log Aktivitas By Akses', 'DaftarKategori' => 'Log Aktivitas By Kategori'];
?>
    <div class="pagetitle d-flex justify-content-between align-items-start">
        <div>
            <h1>
                <a href="index.php?Page=Aktivitas">
                    <i class="bi bi-clock-history"></i> Log Aktivitas
                </a>
            </h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">Log Aktivitas</li>
                </ol>
            </nav>
        </div>
        <button type="button" class="btn btn-md btn-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Pilih Periode Log Aktivitas">
            <i class="bi bi-calendar"></i> Periode
        </button>
    </div>
    <section class="section dashboard">
        <div class="row">
            <div class="col-md-12" id="NotifikasiAktivitas"></div>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header mb-3">
                        <h5 class="card-title mb-1">Log Aktivitas</h5>
                        <small class="text-muted label-periode">Loading...</small>
                    </div>
                    <div class="card-body">
                        <div id="GrafikAktivitas" data-url-data="_Page/Aktivitas/DataAktivitas.php" data-url-tabel="_Page/Aktivitas/TabelAktivitas.php"></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <?php foreach ($DaftarCard as $id => $judul) { ?>
                <div class="col-lg-4 mb-3 d-flex">
                    <div class="card w-100">
                        <div class="card-header mb-3">
                            <h5 class="card-title mb-1"><?php echo $judul; ?></h5>
                            <small class="text-muted label-periode">Loading...</small>
                        </div>
                        <div class="card-body">
                            <div class="list-group list-group-flush daftar-aktivitas" id="<?php echo $id; ?>"></div>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
    </section>
