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
            "Anggota"         => ["_Page/Anggota/ModalAnggota.php", "_Page/Riwayat/ModalRiwayat.php"],
            "Supplier"        => ["_Page/Supplier/ModalSupplier.php", "_Page/Riwayat/ModalRiwayat.php"],
            "Kas"             => ["_Page/Kas/ModalKas.php", "_Page/Riwayat/ModalRiwayat.php"],
            "MutasiKas"       => "_Page/MutasiKas/ModalMutasiKas.php",
            "TransaksiOperasional" => "_Page/TransaksiOperasional/ModalTransaksiOperasional.php",
            "BiayaOperasional" => ["_Page/BiayaOperasional/ModalBiayaOperasional.php", "_Page/Riwayat/ModalRiwayat.php"],
            "KategoriHarga"   => "_Page/KategoriHarga/ModalKategoriHarga.php",
            "Barang"          => ["_Page/Barang/ModalBarang.php", "_Page/Riwayat/ModalRiwayat.php"],
            "BarangExpired"   => ["_Page/BarangExpired/ModalBarangExpired.php", "_Page/Riwayat/ModalRiwayat.php"],
            "Diskon"          => "_Page/Diskon/ModalDiskon.php",
            "Pembelian"       => "_Page/Pembelian/ModalPembelian.php",
            "Penjualan"       => "_Page/Penjualan/ModalPenjualan.php",
            "StockOpename"    => "_Page/StockOpename/ModalStockOpename.php",
            "RekapBiayaOperasional" => "_Page/Laporan/ModalLaporan.php",
            "RekapPembelian"  => "_Page/Laporan/ModalLaporan.php",
            "LaporanPembelianBarang" => "_Page/Laporan/ModalLaporan.php",
            "RekapPenjualan"  => "_Page/Laporan/ModalLaporan.php",
            "LaporanKas"      => "_Page/Laporan/ModalLaporan.php",
            "LaporanEstimasiLaba" => "_Page/Laporan/ModalLaporan.php",
            "LaporanLabaRugi" => "_Page/Laporan/ModalLaporan.php",
            "LaporanUtangPiutang" => "_Page/Laporan/ModalLaporan.php",
            "SettingGeneral"  => "_Page/SettingGeneral/ModalSettingGeneral.php",
            "SettingEmail"    => "_Page/SettingService/ModalSettingService.php",
            "SettingGoogle"   => "_Page/SettingGoogle/ModalSettingGoogle.php",
            "Aktivitas"       => "_Page/Aktivitas/ModalAktivitas.php",
            "Dokumentasi"     => "_Page/Dokumentasi/ModalDokumentasi.php"
        ];

        // Satu halaman dapat memakai lebih dari satu file
        foreach ((array)($modals[$Page] ?? []) as $modal) {
            if (file_exists($modal)) {
                include $modal;
            }
        }
    }
?>
