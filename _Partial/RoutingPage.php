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
            "RekapAnggota"    => "_Page/RekapAnggota/RekapAnggota.php",
            "Supplier"        => "_Page/Supplier/Supplier.php",
            "Kas"             => "_Page/Kas/Kas.php",
            "MutasiKas"       => "_Page/MutasiKas/MutasiKas.php",
            "TransaksiOperasional" => "_Page/TransaksiOperasional/TransaksiOperasional.php",
            "AkunPerkiraan"   => "_Page/AkunPerkiraan/AkunPerkiraan.php",
            "BiayaOperasional" => "_Page/BiayaOperasional/BiayaOperasional.php",
            "KategoriHarga"   => "_Page/KategoriHarga/KategoriHarga.php",
            "Barang"          => "_Page/Barang/Barang.php",
            "BarangExpired"   => "_Page/BarangExpired/BarangExpired.php",
            "Diskon"          => "_Page/Diskon/Diskon.php",
            "Pembelian"       => "_Page/Pembelian/Pembelian.php",
            "Penjualan"       => "_Page/Penjualan/Penjualan.php",
            "Transaksi"       => "_Page/Transaksi/Transaksi.php",
            "TransaksiJualBeli" => "_Page/TransaksiJualBeli/TransaksiJualBeli.php",
            "StockOpename"    => "_Page/StockOpename/StockOpename.php",
            "Pembayaran"      => "_Page/Pembayaran/Pembayaran.php",
            "CetakInvoice"    => "_Page/CetakInvoice/CetakInvoice.php",
            "RekapTransaksi"  => "_Page/RekapTransaksi/RekapTransaksi.php",
            "RekapJualBeli"   => "_Page/RekapJualBeli/RekapJualBeli.php",
            "Jurnal"          => "_Page/Jurnal/Jurnal.php",
            "BukuBesar"       => "_Page/BukuBesar/BukuBesar.php",
            "NeracaSaldo"     => "_Page/NeracaSaldo/NeracaSaldo.php",
            "LabaRugi"        => "_Page/LabaRugi/LabaRugi.php",
            "UtangPiutang"    => "_Page/UtangPiutang/UtangPiutang.php",
            "SettingGeneral"  => "_Page/SettingGeneral/SettingGeneral.php",
            "SettingEmail"    => "_Page/SettingService/SettingService.php",
            "AutoJurnal"      => "_Page/AutoJurnal/AutoJurnal.php",
            "Aktivitas"       => "_Page/Aktivitas/Aktivitas.php",
            "MyProfile"       => "_Page/MyProfile/MyProfile.php",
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
