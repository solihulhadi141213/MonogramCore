<?php
    $PageMenu = !empty($_GET['Page']) ? $_GET['Page'] : "";
    $SubMenu  = !empty($_GET['Sub']) ? $_GET['Sub'] : "";

    // Status aktif untuk menu dropdown
    $isBarangActive       = in_array($PageMenu, ['KategoriHarga', 'Barang', 'BarangExpired', 'Diskon'], true);
    $isRekapitulasiActive = in_array($PageMenu, ['RekapAnggota', 'RekapStok', 'RekapTransaksi', 'RekapJualBeli'], true);
    $isKeuanganActive     = in_array($PageMenu, ['Jurnal', 'BukuBesar', 'NeracaSaldo', 'LabaRugi', 'UtangPiutang'], true);
    $isPengaturanActive   = in_array($PageMenu, ['SettingGeneral', 'SettingEmail', 'AutoJurnal'], true);
    $isAksesActive        = in_array($PageMenu, ['AksesFitur', 'AksesEntitas', 'Akses'], true);
?>
<aside id="sidebar" class="sidebar menu_background">
    <ul class="sidebar-nav" id="sidebar-nav">
        <li class="nav-item">
            <a class="nav-link <?php echo ($PageMenu === "") ? "" : "collapsed"; ?>" href="index.php">
                <i class="bi bi-grid"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <!-- Master -->
        <li class="nav-heading">Master</li>
        <hr>
        <li class="nav-item">
            <a class="nav-link <?php echo ($PageMenu === "Anggota") ? "" : "collapsed"; ?>" href="index.php?Page=Anggota">
                <i class="bi bi-people"></i>
                <span>Member</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($PageMenu === "Supplier") ? "" : "collapsed"; ?>" href="index.php?Page=Supplier">
                <i class="bi bi-truck"></i>
                <span>Supplier</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($PageMenu === "Kas") ? "" : "collapsed"; ?>" href="index.php?Page=Kas">
                <i class="bi bi-wallet2"></i>
                <span>Kas</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($PageMenu === "BiayaOperasional") ? "" : "collapsed"; ?>" href="index.php?Page=BiayaOperasional">
                <i class="bi bi-tags"></i>
                <span>Biaya Operasional</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $isBarangActive ? "" : "collapsed"; ?>" data-bs-target="#barang-nav" data-bs-toggle="collapse" href="javascript:void(0);">
                <i class="bi bi-box-seam"></i>
                <span>Barang</span>
                <i class="bi bi-chevron-down ms-auto"></i>
            </a>
            <ul id="barang-nav" class="nav-content collapse <?php echo $isBarangActive ? "show" : ""; ?>" data-bs-parent="#sidebar-nav">
                <li>
                    <a href="index.php?Page=KategoriHarga" class="<?php echo ($PageMenu === "KategoriHarga") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Kategori Harga</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?Page=Barang" class="<?php echo ($PageMenu === "Barang") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Master Barang</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?Page=BarangExpired" class="<?php echo ($PageMenu === "BarangExpired") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Kode Batch</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?Page=Diskon" class="<?php echo ($PageMenu === "Diskon") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Diskon</span>
                    </a>
                </li>
            </ul>
        </li>

        <!-- Transaksi -->
        <li class="nav-heading">Transaksi</li>
        <hr>
        <li class="nav-item">
            <a class="nav-link <?php echo ($PageMenu === "Pembelian") ? "" : "collapsed"; ?>" href="index.php?Page=Pembelian">
                <i class="bi bi-bag-plus"></i>
                <span>Pembelian</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($PageMenu === "Penjualan") ? "" : "collapsed"; ?>" href="index.php?Page=Penjualan">
                <i class="bi bi-cart-check"></i>
                <span>Penjualan</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($PageMenu === "TransaksiOperasional") ? "" : "collapsed"; ?>" href="index.php?Page=TransaksiOperasional">
                <i class="bi bi-cash-coin"></i>
                <span>Operasional</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($PageMenu === "MutasiKas") ? "" : "collapsed"; ?>" href="index.php?Page=MutasiKas">
                <i class="bi bi-arrow-left-right"></i>
                <span>Mutasi</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($PageMenu === "StockOpename") ? "" : "collapsed"; ?>" href="index.php?Page=StockOpename">
                <i class="bi bi-clipboard-check"></i>
                <span>Stok Opname</span>
            </a>
        </li>

        <!-- Laporan -->
        <li class="nav-heading">Laporan</li>
        <hr>
        <li class="nav-item">
            <a class="nav-link <?php echo $isRekapitulasiActive ? "" : "collapsed"; ?>" data-bs-target="#rekapitulasi-nav" data-bs-toggle="collapse" href="javascript:void(0);">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>Rekapitulasi</span>
                <i class="bi bi-chevron-down ms-auto"></i>
            </a>
            <ul id="rekapitulasi-nav" class="nav-content collapse <?php echo $isRekapitulasiActive ? "show" : ""; ?>" data-bs-parent="#sidebar-nav">
                <li>
                    <a href="index.php?Page=RekapAnggota" class="<?php echo ($PageMenu === "RekapAnggota") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Member</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?Page=RekapStok" class="<?php echo ($PageMenu === "RekapStok") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Stok Barang</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?Page=RekapTransaksi" class="<?php echo ($PageMenu === "RekapTransaksi") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Biaya Operasional</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?Page=RekapJualBeli" class="<?php echo ($PageMenu === "RekapJualBeli") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Penjualan/Pembelian</span>
                    </a>
                </li>
            </ul>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $isKeuanganActive ? "" : "collapsed"; ?>" data-bs-target="#keuangan-nav" data-bs-toggle="collapse" href="javascript:void(0);">
                <i class="bi bi-bar-chart-line"></i>
                <span>Keuangan</span>
                <i class="bi bi-chevron-down ms-auto"></i>
            </a>
            <ul id="keuangan-nav" class="nav-content collapse <?php echo $isKeuanganActive ? "show" : ""; ?>" data-bs-parent="#sidebar-nav">
                <li>
                    <a href="index.php?Page=Jurnal" class="<?php echo ($PageMenu === "Jurnal") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Jurnal</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?Page=BukuBesar" class="<?php echo ($PageMenu === "BukuBesar") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Buku Besar</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?Page=NeracaSaldo" class="<?php echo ($PageMenu === "NeracaSaldo") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Neraca Saldo</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?Page=LabaRugi" class="<?php echo ($PageMenu === "LabaRugi") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Laba/Rugi</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?Page=UtangPiutang" class="<?php echo ($PageMenu === "UtangPiutang") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Utang/Piutang</span>
                    </a>
                </li>
            </ul>
        </li>

        <!-- Sistem -->
        <li class="nav-heading">Sistem</li>
        <hr>
        <li class="nav-item">
            <a class="nav-link <?php echo $isPengaturanActive ? "" : "collapsed"; ?>" data-bs-target="#pengaturan-nav" data-bs-toggle="collapse" href="javascript:void(0);">
                <i class="bi bi-gear"></i>
                <span>Pengaturan</span>
                <i class="bi bi-chevron-down ms-auto"></i>
            </a>
            <ul id="pengaturan-nav" class="nav-content collapse <?php echo $isPengaturanActive ? "show" : ""; ?>" data-bs-parent="#sidebar-nav">
                <li>
                    <a href="index.php?Page=SettingGeneral" class="<?php echo ($PageMenu === "SettingGeneral") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Pengaturan Umum</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?Page=SettingEmail" class="<?php echo ($PageMenu === "SettingEmail") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Email Gateway</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?Page=AutoJurnal" class="<?php echo ($PageMenu === "AutoJurnal") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Auto Jurnal</span>
                    </a>
                </li>
            </ul>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $isAksesActive ? "" : "collapsed"; ?>" data-bs-target="#akses-nav" data-bs-toggle="collapse" href="javascript:void(0);">
                <i class="bi bi-shield-lock"></i>
                <span>Akses</span>
                <i class="bi bi-chevron-down ms-auto"></i>
            </a>
            <ul id="akses-nav" class="nav-content collapse <?php echo $isAksesActive ? "show" : ""; ?>" data-bs-parent="#sidebar-nav">
                <li>
                    <a href="index.php?Page=AksesFitur" class="<?php echo ($PageMenu === "AksesFitur") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Kode Fitur</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?Page=AksesEntitas" class="<?php echo ($PageMenu === "AksesEntitas") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Level Akses</span>
                    </a>
                </li>
                <li>
                    <a href="index.php?Page=Akses" class="<?php echo ($PageMenu === "Akses") ? "active" : ""; ?>">
                        <i class="bi bi-circle"></i><span>Akun Akses</span>
                    </a>
                </li>
            </ul>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($PageMenu === "Aktivitas") ? "" : "collapsed"; ?>" href="index.php?Page=Aktivitas">
                <i class="bi bi-clock-history"></i>
                <span>Log Aktivitas</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo ($PageMenu === "Dokumentasi") ? "" : "collapsed"; ?>" href="index.php?Page=Dokumentasi">
                <i class="bi bi-book"></i>
                <span>Dokumentasi</span>
            </a>
        </li>

        <!-- Lainnya -->
        <li class="nav-heading">Lainnya</li>
        <hr>
        <li class="nav-item">
            <a class="nav-link <?php echo ($PageMenu === "Help") ? "" : "collapsed"; ?>" href="index.php?Page=Help">
                <i class="bi bi-question-circle"></i>
                <span>Bantuan</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link collapsed" href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#ModalLogout">
                <i class="bi bi-box-arrow-right"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>
</aside>
