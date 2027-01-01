<?php
    $date_version = date('YmdHis');

    if (empty($_GET['Page'])) {
        // Default Javascript Diarahkan Ke Dashboard
        echo '<script type="text/javascript" src="_Page/Dashboard/Dashboard.js?V=' . $date_version . '"></script>';
    } else {
        $Page = $_GET['Page'];
        // Routing Javascript Berdasarkan Halaman
        $scripts = [
            "MyProfile"         => ["_Page/MyProfile/MyProfile.js", "_Page/Aktivitas/Aktivitas.js"],
            "AksesFitur"        => "_Page/AksesFitur/AksesFitur.js",
            "AksesEntitas"      => "_Page/AksesEntitas/AksesEntitas.js",
            "Akses"             => "_Page/Akses/Akses.js",
            "Anggota"           => ["_Page/Anggota/Anggota.js", "_Page/Riwayat/Riwayat.js"],
            "Supplier"          => ["_Page/Supplier/Supplier.js", "_Page/Riwayat/Riwayat.js"],
            "Kas"               => ["_Page/Kas/Kas.js", "_Page/Riwayat/Riwayat.js"],
            "MutasiKas"         => "_Page/MutasiKas/MutasiKas.js",
            "TransaksiOperasional" => "_Page/TransaksiOperasional/TransaksiOperasional.js",
            "BiayaOperasional"  => ["_Page/BiayaOperasional/BiayaOperasional.js", "_Page/Riwayat/Riwayat.js"],
            "KategoriHarga"     => "_Page/KategoriHarga/KategoriHarga.js",
            "Barang"            => ["_Page/Barang/Barang.js", "_Page/Riwayat/Riwayat.js"],
            "BarangExpired"     => ["_Page/BarangExpired/BarangExpired.js", "_Page/Riwayat/Riwayat.js"],
            "Diskon"            => "_Page/Diskon/Diskon.js",
            "Pembelian"         => "_Page/Pembelian/Pembelian.js",
            "Penjualan"         => "_Page/Penjualan/Penjualan.js",
            "StockOpename"      => "_Page/StockOpename/StockOpename.js",
            "RekapBiayaOperasional" => "_Page/Laporan/Laporan.js",
            "RekapPembelian"  => "_Page/Laporan/Laporan.js",
            "LaporanPembelianBarang" => "_Page/Laporan/Laporan.js",
            "RekapPenjualan"  => "_Page/Laporan/Laporan.js",
            "LaporanKas"      => "_Page/Laporan/Laporan.js",
            "LaporanEstimasiLaba" => "_Page/Laporan/Laporan.js",
            "LaporanLabaRugi" => "_Page/Laporan/Laporan.js",
            "LaporanUtangPiutang" => "_Page/Laporan/Laporan.js",
            "SettingGeneral"    => "_Page/SettingGeneral/SettingGeneral.js",
            "SettingEmail"      => "_Page/SettingService/SettingService.js",
            "SettingGoogle"     => "_Page/SettingGoogle/SettingGoogle.js",
            "Aktivitas"         => "_Page/Aktivitas/Aktivitas.js",
            "Dokumentasi"       => "_Page/Dokumentasi/Dokumentasi.js"
        ];

        // Satu halaman dapat memakai lebih dari satu file
        foreach ((array)($scripts[$Page] ?? []) as $script) {
            if (file_exists($script)) {
                echo '<script type="text/javascript" src="' . $script . '?V=' . $date_version . '"></script>';
            }
        }
    }
?>
