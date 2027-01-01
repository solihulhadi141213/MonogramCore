<?php
    // Berkas pendukung: tampilan bersama seluruh laporan. Pemanggil mengisi $NamaLaporan.
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include_once "_Page/Akses/_FungsiAkses.php";
    include_once "_Page/Laporan/_FungsiLaporan.php";
    $Laporan = AmbilLaporan($NamaLaporan);

    // Periksa izin membuka laporan ini
    if (IjinAksesSaya($Conn, $SessionIdAkses, $Laporan['izin']) !== 'Ada') {
        include "_Page/Error/NoAccess.php";
        return;
    }
?>
    <div class="pagetitle d-flex justify-content-between align-items-start gap-3">
        <div>
            <h1>
                <a href="index.php?Page=<?php echo $NamaLaporan; ?>">
                    <i class="bi <?php echo $Laporan['ikon']; ?>"></i> <?php echo $Laporan['judul']; ?>
                </a>
            </h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                    <li class="breadcrumb-item active"><?php echo $Laporan['judul']; ?></li>
                </ol>
            </nav>
        </div>
        <button type="button" class="btn btn-md btn-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Pilih Periode Laporan">
            <i class="bi bi-calendar"></i> Periode
        </button>
    </div>
    <section class="section dashboard" id="HalamanLaporan" data-laporan="<?php echo $NamaLaporan; ?>">
        <div class="row">
            <div class="col-md-12" id="NotifikasiLaporan"></div>
        </div>

        <!-- Kartu ringkasan seluruh periode -->
        <div class="row">
            <?php foreach ($Laporan['kartu'] as $nama) { ?>
                <div class="col-12 col-sm-6 col-lg mb-3 d-flex">
                    <div class="card w-100 mb-0">
                        <div class="card-body p-3">
                            <small class="text-muted"><?php echo $Laporan['kolom'][$nama][0]; ?></small>
                            <div class="<?php echo count($Laporan['kartu']) > 4 ? 'fs-6' : 'fs-5'; ?> fw-bold kartu-laporan">-</div>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header mb-3">
                        <h5 class="card-title mb-1">Grafik</h5>
                        <small class="text-muted label-periode">Loading...</small>
                    </div>
                    <div class="card-body">
                        <div id="GrafikLaporan" data-warna="<?php echo implode(',', $Laporan['grafik']); ?>"></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header mb-3 d-flex justify-content-between align-items-start">
                        <div>
                            <h5 class="card-title mb-1">Tabel Rekapitulasi</h5>
                            <small class="text-muted label-periode">Loading...</small>
                        </div>
                        <form action="_Page/Laporan/ProsesExportLaporan.php" method="POST" target="_blank" id="ProsesExportRekap">
                            <input type="hidden" name="csrf_token" value="<?php echo TokenCsrf(); ?>">
                            <input type="hidden" name="laporan" value="<?php echo $NamaLaporan; ?>">
                            <input type="hidden" name="jenis" value="Rekap">
                            <input type="hidden" name="waktu">
                            <button type="submit" class="btn btn-md btn-secondary btn-floating" title="Export Tabel Rekapitulasi" disabled>
                                <i class="bi bi-cloud-arrow-down"></i>
                            </button>
                        </form>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th id="KolomPeriode">Periode</th>
                                        <?php foreach ($Laporan['kolom'] as [$judul]) { ?>
                                            <th class="text-end"><?php echo $judul; ?></th>
                                        <?php } ?>
                                    </tr>
                                </thead>
                                <tbody id="TabelLaporan"></tbody>
                                <tfoot id="TotalLaporan"></tfoot>
                            </table>
                        </div>
                        <small class="text-muted">Klik salah satu baris untuk melihat rinciannya. <?php echo $Laporan['catatan']; ?> <span id="TambahanLaporan"></span></small>
                    </div>
                </div>
            </div>
        </div>
    </section>
