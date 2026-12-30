<div class="pagetitle">
    <h1>
        <a href="index.php">
            <i class="bi bi-grid"></i> Dashboard
        </a>
    </h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Dashboard</li>
        </ol>
    </nav>
</div>
<section class="section dashboard">
    <div class="row">
        <div class="col-md-12" id="notifikasi_proses"></div>
    </div>

    <!-- Ringkasan utama dashboard -->
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-sm-6 d-flex">
            <div class="card info-card stat-card stat-card--barang w-100 mb-0">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Barang</div>
                        <div class="stat-value" id="put_count_item_barang" data-target="0">0 Item</div>
                    </div>
                    <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6 d-flex">
            <div class="card info-card stat-card stat-card--penjualan w-100 mb-0">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Penjualan</div>
                        <div class="stat-value" id="put_nominal_penjualan" data-target="0">Rp 0</div>
                    </div>
                    <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                        <i class="bi bi-cart-check"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6 d-flex">
            <div class="card info-card stat-card stat-card--pembelian w-100 mb-0">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Pembelian</div>
                        <div class="stat-value" id="put_nominal_pembelian" data-target="0">Rp 0</div>
                    </div>
                    <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                        <i class="bi bi-bag-plus"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6 d-flex">
            <div class="card info-card stat-card stat-card--operasional w-100 mb-0">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Operasional</div>
                        <div class="stat-value" id="put_nominal_transaksi" data-target="0">Rp 0</div>
                    </div>
                    <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Identitas butik dan grafik penjualan/pembelian -->
    <div class="row align-items-stretch g-3 mb-4">
        <div class="col-lg-3 d-flex">
            <div class="card company-card w-100 mb-0">
                <div class="card-body d-flex flex-column justify-content-between p-4">
                    <div class="d-flex flex-column align-items-center text-center gap-3">
                        <?php
                            // Data identitas perusahaan berasal dari SettingGeneral.php yang dimuat index.php.
                            $namaPerusahaan = !empty($title_page) ? $title_page : 'Monogram Core';
                            $zonaWaktuLogin = $DataAksesLogin['local_timezone_user'] ?? 'Asia/Jakarta';
                            if (!in_array($zonaWaktuLogin, DateTimeZone::listIdentifiers(), true)) {
                                $zonaWaktuLogin = 'Asia/Jakarta';
                            }
                        ?>
                        <?php $logoFile = !empty($logo) ? rawurlencode(basename($logo)) : 'Default-Logo.png'; ?>
                        <img src="assets/img/Company/<?php echo $logoFile; ?>"
                            alt="Logo <?php echo htmlspecialchars($namaPerusahaan, ENT_QUOTES, 'UTF-8'); ?>"
                            class="company-card-logo">
                        <div class="w-100">
                            <h4 class="company-card-name">
                                <?php echo htmlspecialchars($namaPerusahaan, ENT_QUOTES, 'UTF-8'); ?>
                            </h4>
                            <div class="company-card-meta">
                                <?php if (!empty($alamat_bisnis)) { ?><div><i class="bi bi-geo-alt me-1"></i><?php echo htmlspecialchars($alamat_bisnis, ENT_QUOTES, 'UTF-8'); ?></div><?php } ?>
                                <?php if (!empty($telepon_bisnis)) { ?><div><i class="bi bi-telephone me-1"></i><?php echo htmlspecialchars($telepon_bisnis, ENT_QUOTES, 'UTF-8'); ?></div><?php } ?>
                                <?php if (!empty($email_bisnis)) { ?><div><i class="bi bi-envelope me-1"></i><?php echo htmlspecialchars($email_bisnis, ENT_QUOTES, 'UTF-8'); ?></div><?php } ?>
                            </div>
                        </div>
                    </div>
                    <div class="company-card-clock mt-4">
                        <div class="company-card-clock__date" id="tanggal_menarik">Hari, 01 Januari 1900</div>
                        <div class="company-card-clock__time" id="jam_menarik">00:00:00</div>
                        <small class="company-card-clock__timezone" id="dashboard_timezone_label" data-timezone="<?php echo htmlspecialchars($zonaWaktuLogin, ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo htmlspecialchars($zonaWaktuLogin, ENT_QUOTES, 'UTF-8'); ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-9 d-flex">
            <div class="card w-100 mb-0">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-1">Penjualan dan Pembelian</h5>
                        <small class="text-muted">Rekap bulanan tahun <span id="chart_tahun_label"><?php echo date('Y'); ?></span></small>
                    </div>
                    <div class="dashboard-chart-legend"><span><i class="bi bi-circle-fill text-primary"></i> Penjualan</span><span><i class="bi bi-circle-fill text-success"></i> Pembelian</span></div>
                </div>
                <div class="card-body pt-2">
                    <div id="chart"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Daftar aktivitas dan peringatan stok -->
    <div class="row g-3 dashboard-activity-row">
        <div class="col-lg-3 col-md-6">
            <section class="card dashboard-list-card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Transaksi Penjualan</h5></div>
                <ul class="list-group list-group-flush" id="dashboard_penjualan"><li class="list-group-item text-muted small">Memuat data...</li></ul>
            </section>
        </div>
        <div class="col-lg-3 col-md-6">
            <section class="card dashboard-list-card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Transaksi Pembelian</h5></div>
                <ul class="list-group list-group-flush" id="dashboard_pembelian"><li class="list-group-item text-muted small">Memuat data...</li></ul>
            </section>
        </div>
        <div class="col-lg-3 col-md-6">
            <section class="card dashboard-list-card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Beban Operasional Terbaru</h5></div>
                <ul class="list-group list-group-flush" id="dashboard_operasional"><li class="list-group-item text-muted small">Memuat data...</li></ul>
            </section>
        </div>
        <div class="col-lg-3 col-md-6">
            <section class="card dashboard-list-card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Stok Barang Hampir Habis</h5></div>
                <ul class="list-group list-group-flush" id="dashboard_stok"><li class="list-group-item text-muted small">Memuat data...</li></ul>
            </section>
        </div>
    </div>
</section>
