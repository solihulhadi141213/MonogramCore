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
            "Anggota"           => "_Page/Anggota/Anggota.js",
            "RekapAnggota"      => "_Page/RekapAnggota/RekapAnggota.js",
            "Supplier"          => "_Page/Supplier/Supplier.js",
            "Kas"               => "_Page/Kas/Kas.js",
            "MutasiKas"         => "_Page/MutasiKas/MutasiKas.js",
            "TransaksiOperasional" => "_Page/TransaksiOperasional/TransaksiOperasional.js",
            "AkunPerkiraan"     => "_Page/AkunPerkiraan/AkunPerkiraan.js",
            "BiayaOperasional"  => "_Page/BiayaOperasional/BiayaOperasional.js",
            "KategoriHarga"     => "_Page/KategoriHarga/KategoriHarga.js",
            "Barang"            => "_Page/Barang/Barang.js",
            "BarangExpired"     => "_Page/BarangExpired/BarangExpired.js",
            "Diskon"            => "_Page/Diskon/Diskon.js",
            "Pembelian"         => "_Page/Pembelian/Pembelian.js",
            "Penjualan"         => "_Page/Penjualan/Penjualan.js",
            "TransaksiJualBeli" => "_Page/TransaksiJualBeli/Transaksi.js",
            "StockOpename"      => "_Page/StockOpename/StockOpename.js",
            "Pembayaran"        => "_Page/Pembayaran/Pembayaran.js",
            "RekapTransaksi"    => "_Page/RekapTransaksi/RekapTransaksi.js",
            "RekapJualBeli"     => "_Page/RekapJualBeli/RekapJualBeli.js",
            "Jurnal"            => "_Page/Jurnal/Jurnal.js",
            "BukuBesar"         => "_Page/BukuBesar/BukuBesar.js",
            "NeracaSaldo"       => "_Page/NeracaSaldo/NeracaSaldo.js",
            "LabaRugi"          => "_Page/LabaRugi/LabaRugi.js",
            "UtangPiutang"      => "_Page/UtangPiutang/UtangPiutang.js",
            "SettingGeneral"    => "_Page/SettingGeneral/SettingGeneral.js",
            "SettingEmail"      => "_Page/SettingService/SettingService.js",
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
