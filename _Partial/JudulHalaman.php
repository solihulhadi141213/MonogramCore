<?php
    // Nama fitur untuk title browser; daftarnya mengikuti halaman pada RoutingPage.php.
    // Halaman yang tidak dikenal memakai Beranda karena router juga menampilkan Dashboard.
    $judul_halaman = [
        "AksesFitur"      => "Kode Fitur",
        "AksesEntitas"    => "Level Akses",
        "Akses"           => "Akun Akses",
        "Anggota"         => "Member",
        "Supplier"        => "Supplier",
        "Kas"             => "Kas",
        "MutasiKas"       => "Mutasi Kas",
        "TransaksiOperasional" => "Transaksi Operasional",
        "BiayaOperasional" => "Biaya Operasional",
        "KategoriHarga"   => "Kategori Harga",
        "Barang"          => "Barang",
        "BarangExpired"   => "Kode Batch",
        "Diskon"          => "Diskon",
        "Pembelian"       => "Pembelian",
        "Penjualan"       => "Penjualan",
        "StockOpename"    => "Stok Opname",
        "RekapBiayaOperasional" => "Rekapitulasi Biaya Operasional",
        "RekapPembelian"  => "Rekapitulasi Pembelian",
        "LaporanPembelianBarang" => "Laporan Pembelian Barang",
        "RekapPenjualan"  => "Rekapitulasi Penjualan",
        "LaporanKas"      => "Laporan Kas",
        "LaporanEstimasiLaba" => "Laporan Estimasi Laba",
        "LaporanLabaRugi" => "Laporan Laba/Rugi",
        "LaporanUtangPiutang" => "Laporan Utang/Piutang",
        "SettingGeneral"  => "Pengaturan Umum",
        "SettingEmail"    => "Email Gateway",
        "SettingGoogle"   => "Kredensial Google",
        "Aktivitas"       => "Log Aktivitas",
        "MyProfile"       => "Profil Saya",
        "Dokumentasi"     => "Dokumentasi",
        "Help"            => "Bantuan",
        "Error"           => "Terjadi Kesalahan"
    ];
    $judul_fitur = $judul_halaman[is_string($_GET['Page'] ?? null) ? $_GET['Page'] : ''] ?? 'Beranda';
?>
