<?php
    // Berkas pendukung: modal periode dan tabel log, dipakai oleh Log Aktivitas dan Profil Saya.
    // Pemanggil mengisi $MilikLog (null = semua user, atau id_akses pada Profil Saya) dan $UrlExportLog.
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include_once "_Page/Akses/_FungsiAkses.php";
    include_once "_Page/Aktivitas/_FungsiAktivitas.php";
    $csrfToken = TokenCsrf();

    // Tahun yang dapat dipilih dimulai dari log pertama sampai tahun sekarang
    $tahunSekarang = (int)WaktuLokal('Y');
    $stmt = $Conn->prepare("SELECT MIN(datetime_log) AS waktu FROM log" . ($MilikLog === null ? '' : ' WHERE id_akses = ?'));
    $stmt->execute($MilikLog === null ? null : [$MilikLog]);
    $logPertama = $stmt->get_result()->fetch_assoc()['waktu'];
    $stmt->close();
    $tahunPertama = $logPertama === null ? $tahunSekarang : min($tahunSekarang, (int)UtcKeLokal($logPertama, 'Y'));
?>
<!-- Modal pilihan periode. -->
<div class="modal fade" id="ModalFilter" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesFilterAktivitas">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-calendar"></i> Periode Log Aktivitas</h5>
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
                                <?php for ($tahun = $tahunSekarang; $tahun >= $tahunPertama; $tahun--) { ?>
                                    <option value="<?php echo $tahun; ?>"><?php echo $tahun; ?></option>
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

<!-- Modal tabel log; dipakai bersama oleh card periode, user, dan kategori. -->
<div class="modal fade" id="ModalDaftarAktivitas" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <form action="<?php echo $UrlExportLog; ?>" method="POST" target="_blank" id="ProsesExportAktivitas">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="waktu">
                <input type="hidden" name="id_akses">
                <input type="hidden" name="kategori">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-clock-history"></i> <span id="JudulDaftarAktivitas">Log Aktivitas</span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><small class="text-muted" id="InfoDaftarAktivitas"></small></div>
                    <div class="area-gulir" id="AreaDaftarAktivitas" tabindex="0" role="region" aria-label="Tabel log aktivitas">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="text-center">No</th>
                                    <th>Tanggal/Jam</th>
                                    <?php echo $MilikLog === null ? '<th>User</th>' : ''; ?>
                                    <th>Kategori</th>
                                    <th>Deskripsi</th>
                                </tr>
                            </thead>
                            <tbody id="TabelDaftarAktivitas"></tbody>
                        </table>
                        <div class="text-center p-2" id="StatusDaftarAktivitas"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary" id="ButtonExportAktivitas" disabled>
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
