<?php
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Modal hanya disiapkan untuk pengguna yang boleh melihat riwayat pada halaman ini
    include_once "_Page/Akses/_FungsiAkses.php";
    include_once "_Page/Riwayat/_FungsiRiwayat.php";
    $Riwayat = AmbilRiwayat($Page);
    if ($Riwayat === null || IjinAksesSaya($Conn, $SessionIdAkses, $Riwayat['izin']) !== 'Ada') {
        return;
    }
    $Riwayat    = TerapkanIzinRiwayat($Conn, $SessionIdAkses, $Riwayat);
    $tabPertama = array_key_first($Riwayat['tab']);
?>
<!-- Modal riwayat transaksi; isinya dimuat bertahap oleh Riwayat.js -->
<div class="modal fade" id="ModalRiwayat" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <form action="_Page/Riwayat/ProsesExportRiwayat.php" method="POST" target="_blank" id="ProsesExportRiwayat">
                <input type="hidden" name="csrf_token" value="<?php echo TokenCsrf(); ?>">
                <input type="hidden" name="halaman" value="<?php echo $Page; ?>">
                <input type="hidden" name="id">
                <input type="hidden" name="tab" value="<?php echo $tabPertama; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-clock-history"></i> <span id="JudulRiwayat" data-awal="<?php echo $Riwayat['judul']; ?>"><?php echo $Riwayat['judul']; ?></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3" id="KartuRiwayat"></div>
                    <ul class="nav nav-tabs mb-3" role="tablist">
                        <?php foreach ($Riwayat['tab'] as $nama => $tab) { ?>
                            <li class="nav-item" role="presentation">
                                <button type="button" class="nav-link<?php echo $nama === $tabPertama ? ' active' : ''; ?>" role="tab" data-bs-toggle="tab" data-bs-target="#TabRiwayat_<?php echo $nama; ?>" data-tab="<?php echo $nama; ?>" aria-controls="TabRiwayat_<?php echo $nama; ?>" aria-selected="<?php echo $nama === $tabPertama ? 'true' : 'false'; ?>">
                                    <?php echo $tab['judul']; ?> <span class="badge bg-secondary jumlah-riwayat"></span>
                                </button>
                            </li>
                        <?php } ?>
                    </ul>
                    <div class="tab-content">
                        <?php foreach ($Riwayat['tab'] as $nama => $tab) { ?>
                            <div class="tab-pane fade<?php echo $nama === $tabPertama ? ' show active' : ''; ?>" id="TabRiwayat_<?php echo $nama; ?>" role="tabpanel">
                                <div class="area-gulir area-riwayat" tabindex="0" role="region" aria-label="Tabel <?php echo $tab['judul']; ?>">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th class="text-center">No</th>
                                                <?php foreach (KolomTampil($tab) as [$judul, , $jenis]) { ?>
                                                    <th class="<?php echo str_replace('text-break', 'text-nowrap', KelasKolom($jenis)); ?>"><?php echo $judul; ?></th>
                                                <?php } ?>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                    <div class="text-center p-2 status-riwayat"></div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="mt-2"><small class="text-muted"><?php echo $Riwayat['catatan']; ?> <span id="InfoExportRiwayat"></span></small></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary" id="ButtonExportRiwayat" disabled>
                        <i class="bi bi-cloud-arrow-down"></i> Export Excel
                    </button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
