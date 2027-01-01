<?php
    if (empty($_GET['Page'])) {
        include "_Page/Dashboard/Dashboard.php";
    } else {
        $Page = $_GET['Page'];
        // Index Halaman Aktif (MonogramCore - Butik)
        $page_array = [
            "AksesFitur"      => "_Page/AksesFitur/AksesFitur.php",
            "AksesEntitas"    => "_Page/AksesEntitas/AksesEntitas.php",
            "Akses"           => "_Page/Akses/Akses.php",
            "Anggota"         => "_Page/Anggota/Anggota.php",
            "Supplier"        => "_Page/Supplier/Supplier.php",
            "Kas"             => "_Page/Kas/Kas.php",
            "MutasiKas"       => "_Page/MutasiKas/MutasiKas.php",
            "TransaksiOperasional" => "_Page/TransaksiOperasional/TransaksiOperasional.php",
            "BiayaOperasional" => "_Page/BiayaOperasional/BiayaOperasional.php",
            "KategoriHarga"   => "_Page/KategoriHarga/KategoriHarga.php",
            "Barang"          => "_Page/Barang/Barang.php",
            "BarangExpired"   => "_Page/BarangExpired/BarangExpired.php",
            "Diskon"          => "_Page/Diskon/Diskon.php",
            "Pembelian"       => "_Page/Pembelian/Pembelian.php",
            "Penjualan"       => "_Page/Penjualan/Penjualan.php",
            "StockOpename"    => "_Page/StockOpename/StockOpename.php",
            "RekapBiayaOperasional" => "_Page/RekapBiayaOperasional/RekapBiayaOperasional.php",
            "RekapPembelian"  => "_Page/RekapPembelian/RekapPembelian.php",
            "LaporanPembelianBarang" => "_Page/LaporanPembelianBarang/LaporanPembelianBarang.php",
            "RekapPenjualan"  => "_Page/RekapPenjualan/RekapPenjualan.php",
            "LaporanKas"      => "_Page/LaporanKas/LaporanKas.php",
            "LaporanEstimasiLaba" => "_Page/LaporanEstimasiLaba/LaporanEstimasiLaba.php",
            "LaporanLabaRugi" => "_Page/LaporanLabaRugi/LaporanLabaRugi.php",
            "LaporanUtangPiutang" => "_Page/LaporanUtangPiutang/LaporanUtangPiutang.php",
            "SettingGeneral"  => "_Page/SettingGeneral/SettingGeneral.php",
            "SettingEmail"    => "_Page/SettingService/SettingService.php",
            "SettingGoogle"   => "_Page/SettingGoogle/SettingGoogle.php",
            "Aktivitas"       => "_Page/Aktivitas/Aktivitas.php",
            "MyProfile"       => "_Page/MyProfile/MyProfile.php",
            "Dokumentasi"     => "_Page/Dokumentasi/Dokumentasi.php",
            "Help"            => "_Page/Help/Help.php",
            "Error"           => "_Page/Error/Error.php"
        ];

        if (array_key_exists($Page, $page_array) && file_exists($page_array[$Page])) {
            include $page_array[$Page];
        } else {
            include "_Page/Dashboard/Dashboard.php";
        }
    }
?>
