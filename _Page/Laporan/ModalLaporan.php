<?php
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Modal hanya disiapkan untuk pengguna yang boleh membuka laporan pada halaman ini
    include_once "_Page/Akses/_FungsiAkses.php";
    include_once "_Page/Laporan/_FungsiLaporan.php";
    $Laporan = AmbilLaporan($Page);
    if ($Laporan === null || IjinAksesSaya($Conn, $SessionIdAkses, $Laporan['izin']) !== 'Ada') {
        return;
    }

    // Tahun yang dapat dipilih dimulai dari transaksi pertama sampai tahun transaksi terakhir atau tahun sekarang
    $tahunSekarang = (int)WaktuLokal('Y');
    $batas         = $Conn->query("SELECT MIN(datetime_transaksi) AS awal, MAX(datetime_transaksi) AS akhir FROM transaksi")->fetch_assoc();
    $tahunAwal     = $batas['awal'] === null ? $tahunSekarang : min($tahunSekarang, (int)UtcKeLokal($batas['awal'], 'Y'));
    $tahunAkhir    = $batas['akhir'] === null ? $tahunSekarang : max($tahunSekarang, (int)UtcKeLokal($batas['akhir'], 'Y'));
?>
<!-- Modal pilihan periode -->
<div class="modal fade" id="ModalFilter" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesFilterLaporan">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-calendar"></i> Periode Laporan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="FilterPeriode">Periode Data</label>
                            <select id="FilterPeriode" class="form-control">
                                <option value="Tahunan" selected>Tahunan</option>
                                <option value="Bulanan">Bulanan</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="FilterTahun">Tahun</label>
                            <select id="FilterTahun" class="form-control">
                                <?php for ($tahun = $tahunAkhir; $tahun >= $tahunAwal; $tahun--) { ?>
                                    <option value="<?php echo $tahun; ?>"<?php echo $tahun === $tahunSekarang ? ' selected' : ''; ?>><?php echo $tahun; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3 d-none" id="BarisFilterBulan">
                        <div class="col-md-12">
                            <label for="FilterBulan">Bulan</label>
                            <select id="FilterBulan" class="form-control">
                                <?php foreach (NAMA_BULAN_LOG as $i => $bulan) { ?>
                                    <option value="<?php echo sprintf('%02d', $i + 1); ?>"<?php echo $i + 1 === (int)WaktuLokal('n') ? ' selected' : ''; ?>><?php echo $bulan; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                    <?php if (!empty($Laporan['pilihKas'])) { ?>
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <label for="FilterKas">Kas</label>
                                <select id="FilterKas" name="id_kas" class="form-control saring-laporan">
                                    <?php echo str_replace('<option value=""></option>', '<option value="">Semua Kas</option>', OpsiKas($Conn)); ?>
                                </select>
                            </div>
                        </div>
                    <?php } ?>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check"></i> Tampilkan
                    </button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal rincian satu baris tabel rekapitulasi -->
<div class="modal fade" id="ModalRincianLaporan" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <form action="_Page/Laporan/ProsesExportLaporan.php" method="POST" target="_blank" id="ProsesExportRincian">
                <input type="hidden" name="csrf_token" value="<?php echo TokenCsrf(); ?>">
                <input type="hidden" name="laporan" value="<?php echo $Page; ?>">
                <input type="hidden" name="jenis" value="Rincian">
                <input type="hidden" name="waktu">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi <?php echo $Laporan['ikon']; ?>"></i> <?php echo $Laporan['judul']; ?>: <span id="JudulRincianLaporan"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><small class="text-muted" id="InfoRincianLaporan"></small></div>
                    <div class="area-gulir" id="AreaRincianLaporan" tabindex="0" role="region" aria-label="Tabel rincian laporan">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="text-center">No</th>
                                    <?php foreach (KolomTampil($Laporan['rincian']) as [$judul, , $jenis]) { ?>
                                        <th class="<?php echo str_replace('text-break', 'text-nowrap', KelasKolom($jenis)); ?>"><?php echo $judul; ?></th>
                                    <?php } ?>
                                </tr>
                            </thead>
                            <tbody id="TabelRincianLaporan"></tbody>
                        </table>
                        <div class="text-center p-2" id="StatusRincianLaporan"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary" id="ButtonExportRincian" disabled>
                        <i class="bi bi-cloud-arrow-down"></i> Export
                    </button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
