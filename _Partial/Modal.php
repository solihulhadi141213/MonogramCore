<?php
    // Modal Global
    include "_Page/Logout/ModalLogout.php";

    // Modal Berdasarkan Feature (Page)
    if (!empty($_GET['Page'])) {
        $Page = $_GET['Page'];

        $modals = [
            "MyProfile"       => "_Page/MyProfile/ModalMyProfile.php",
            "AksesFitur"      => "_Page/AksesFitur/ModalAksesFitur.php",
            "AksesEntitas"    => "_Page/AksesEntitas/ModalAksesEntitas.php",
            "Akses"           => "_Page/Akses/ModalAkses.php",
            "Anggota"         => "_Page/Anggota/ModalAnggota.php",
            "RekapAnggota"    => "_Page/RekapAnggota/ModalRekapAnggota.php",
            "Supplier"        => "_Page/Supplier/ModalSupplier.php",
            "Kas"             => "_Page/Kas/ModalKas.php",
            "MutasiKas"       => "_Page/MutasiKas/ModalMutasiKas.php",
            "TransaksiOperasional" => "_Page/TransaksiOperasional/ModalTransaksiOperasional.php",
            "AkunPerkiraan"   => "_Page/AkunPerkiraan/ModalAkunPerkiraan.php",
            "BiayaOperasional" => "_Page/BiayaOperasional/ModalBiayaOperasional.php",
            "KategoriHarga"   => "_Page/KategoriHarga/ModalKategoriHarga.php",
            "Barang"          => "_Page/Barang/ModalBarang.php",
            "BarangExpired"   => "_Page/BarangExpired/ModalBarangExpired.php",
            "Diskon"          => "_Page/Diskon/ModalDiskon.php",
            "Pembelian"       => "_Page/Pembelian/ModalPembelian.php",
            "Penjualan"       => "_Page/Penjualan/ModalPenjualan.php",
            "Transaksi"       => "_Page/Transaksi/ModalTransaksi.php",
            "StockOpename"    => "_Page/StockOpename/ModalStockOpename.php",
            "Pembayaran"      => "_Page/Pembayaran/ModalPembayaran.php",
            "RekapTransaksi"  => "_Page/RekapTransaksi/ModalRekapTransaksi.php",
            "RekapJualBeli"   => "_Page/RekapJualBeli/ModalRekapJualBeli.php",
            "Jurnal"          => "_Page/Jurnal/ModalJurnal.php",
            "BukuBesar"       => "_Page/BukuBesar/ModalBukuBesar.php",
            "NeracaSaldo"     => "_Page/NeracaSaldo/ModalNeracaSaldo.php",
            "LabaRugi"        => "_Page/LabaRugi/ModalLabaRugi.php",
            "UtangPiutang"    => "_Page/UtangPiutang/ModalUtangPiutang.php",
            "SettingGeneral"  => "_Page/SettingGeneral/ModalSettingGeneral.php",
            "SettingEmail"    => "_Page/SettingService/ModalSettingService.php",
            "AutoJurnal"      => "_Page/AutoJurnal/ModalAutoJurnal.php",
            "Aktivitas"       => "_Page/Aktivitas/ModalAktivitas.php",
            "Help"            => "_Page/Help/ModalHelp.php"
        ];

        if (isset($modals[$Page]) && file_exists($modals[$Page])) {
            include $modals[$Page];
        }
    }
?>
