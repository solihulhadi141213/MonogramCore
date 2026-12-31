-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 31, 2026 at 03:05 PM
-- Server version: 8.4.7
-- PHP Version: 8.5.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `monogram`
--

-- --------------------------------------------------------

--
-- Table structure for table `akses`
--

DROP TABLE IF EXISTS `akses`;
CREATE TABLE IF NOT EXISTS `akses` (
  `id_akses` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik akun pengguna',
  `nama_akses` varchar(255) NOT NULL COMMENT 'Nama lengkap pengguna',
  `kontak_akses` varchar(20) DEFAULT NULL COMMENT 'Nomor telepon/WhatsApp pengguna',
  `email_akses` varchar(255) NOT NULL COMMENT 'Alamat email pengguna, dipakai saat login',
  `password` varchar(255) NOT NULL COMMENT 'Hash password; jangan pernah menyimpan password asli',
  `image_akses` varchar(255) DEFAULT NULL COMMENT 'Nama file foto profil pengguna',
  `akses` varchar(50) NOT NULL COMMENT 'Nama role/entitas akses, lihat akses_entitas.akses (contoh: Owner, Kasir, Gudang)',
  `datetime_daftar` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Tanggal dan jam akun didaftarkan',
  `datetime_update` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Tanggal dan jam akun terakhir diubah',
  PRIMARY KEY (`id_akses`),
  KEY `idx_akses_email` (`email_akses`),
  KEY `idx_akses_role` (`akses`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Akun pengguna aplikasi (owner, manager, kasir, gudang, akuntan)';

-- --------------------------------------------------------

--
-- Table structure for table `akses_entitas`
--

DROP TABLE IF EXISTS `akses_entitas`;
CREATE TABLE IF NOT EXISTS `akses_entitas` (
  `uuid_akses_entitas` varchar(36) NOT NULL COMMENT 'ID unik role/entitas akses',
  `akses` varchar(50) NOT NULL COMMENT 'Nama role (contoh: Owner, Manager, Kasir, Gudang, Akuntan)',
  `keterangan` text NOT NULL COMMENT 'Penjelasan tugas dan wewenang role',
  PRIMARY KEY (`uuid_akses_entitas`),
  KEY `idx_entitas_akses` (`akses`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Master role/kelompok pengguna';

-- --------------------------------------------------------

--
-- Table structure for table `akses_fitur`
--

DROP TABLE IF EXISTS `akses_fitur`;
CREATE TABLE IF NOT EXISTS `akses_fitur` (
  `id_akses_fitur` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik fitur',
  `kode` varchar(32) NOT NULL COMMENT 'Kode fitur yang diperiksa oleh script PHP saat validasi izin',
  `nama` varchar(100) NOT NULL COMMENT 'Nama fitur yang tampil di halaman pengaturan izin',
  `kategori` varchar(50) NOT NULL COMMENT 'Kelompok/modul fitur (contoh: Barang, Penjualan, Laporan)',
  `keterangan` text NOT NULL COMMENT 'Penjelasan fungsi fitur',
  PRIMARY KEY (`id_akses_fitur`),
  KEY `idx_fitur_kode` (`kode`),
  KEY `idx_fitur_kategori` (`kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Master fitur aplikasi yang aksesnya dapat dibatasi';

-- --------------------------------------------------------

--
-- Table structure for table `akses_ijin`
--

DROP TABLE IF EXISTS `akses_ijin`;
CREATE TABLE IF NOT EXISTS `akses_ijin` (
  `id_akses` int NOT NULL COMMENT 'Pengguna pemilik izin, relasi ke akses.id_akses',
  `id_akses_fitur` int NOT NULL COMMENT 'Fitur yang diizinkan, relasi ke akses_fitur.id_akses_fitur',
  `kode` varchar(32) NOT NULL COMMENT 'Salinan akses_fitur.kode agar pemeriksaan izin tidak perlu JOIN',
  `nama` varchar(100) NOT NULL COMMENT 'Salinan akses_fitur.nama',
  `kategori` varchar(50) NOT NULL COMMENT 'Salinan akses_fitur.kategori',
  `id_akses_ijin` bigint UNSIGNED NOT NULL AUTO_INCREMENT INVISIBLE COMMENT 'Primary key teknis; tersembunyi dari SELECT *',
  PRIMARY KEY (`id_akses_ijin`),
  KEY `idx_ijin_akses_kode` (`id_akses`,`kode`),
  KEY `id_akses_fitur` (`id_akses_fitur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Izin fitur yang dimiliki setiap pengguna';

-- --------------------------------------------------------

--
-- Table structure for table `akses_login`
--

DROP TABLE IF EXISTS `akses_login`;
CREATE TABLE IF NOT EXISTS `akses_login` (
  `id_akses` int NOT NULL COMMENT 'ID pemilik sesi; tabel asalnya mengikuti kolom kategori',
  `kategori` varchar(20) NOT NULL COMMENT 'Jenis pemilik sesi. Nilai bawaan aplikasi lama: Anggota, Pengurus',
  `token` varchar(255) NOT NULL COMMENT 'Token sesi login',
  `date_creat` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Tanggal dan jam sesi dibuat (UTC)',
  `date_expired` datetime NOT NULL COMMENT 'Tanggal dan jam sesi berakhir (UTC)',
  `id_akses_login` bigint UNSIGNED NOT NULL AUTO_INCREMENT INVISIBLE COMMENT 'Primary key teknis; tersembunyi dari SELECT *',
  `local_timezone_user` varchar(255) NOT NULL COMMENT ' 	Informasi zona waktu user 	',
  PRIMARY KEY (`id_akses_login`),
  KEY `id_akses` (`id_akses`),
  KEY `idx_login_token` (`token`),
  KEY `idx_login_expired` (`date_expired`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Sesi login yang sedang aktif beserta masa berlakunya';

-- --------------------------------------------------------

--
-- Table structure for table `akses_referensi`
--

DROP TABLE IF EXISTS `akses_referensi`;
CREATE TABLE IF NOT EXISTS `akses_referensi` (
  `id_akses_referensi` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik referensi izin',
  `uuid_akses_entitas` varchar(36) NOT NULL COMMENT 'Role, relasi ke akses_entitas.uuid_akses_entitas',
  `id_akses_fitur` int NOT NULL COMMENT 'Fitur bawaan role, relasi ke akses_fitur.id_akses_fitur',
  PRIMARY KEY (`id_akses_referensi`),
  KEY `uuid_akses_entitas` (`uuid_akses_entitas`),
  KEY `id_akses_fitur` (`id_akses_fitur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Template izin fitur bawaan untuk setiap role';

-- --------------------------------------------------------

--
-- Table structure for table `akun_perkiraan`
--

DROP TABLE IF EXISTS `akun_perkiraan`;
CREATE TABLE IF NOT EXISTS `akun_perkiraan` (
  `id_perkiraan` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik akun perkiraan',
  `kode` varchar(20) DEFAULT NULL COMMENT 'Kode akun (contoh: 1.1.01)',
  `nama` varchar(255) DEFAULT NULL COMMENT 'Nama akun (contoh: Kas, Persediaan, Penjualan)',
  `level` int NOT NULL COMMENT 'Tingkat kedalaman akun dalam hierarki',
  `saldo_normal` varchar(10) NOT NULL COMMENT 'Posisi saldo normal: Debet, Kredit',
  `kd1` varchar(25) DEFAULT NULL COMMENT 'Kode akun pada level 1',
  `kd2` varchar(25) DEFAULT NULL COMMENT 'Kode akun pada level 2',
  `kd3` varchar(25) DEFAULT NULL COMMENT 'Kode akun pada level 3',
  `kd4` varchar(25) DEFAULT NULL COMMENT 'Kode akun pada level 4',
  `kd5` varchar(25) DEFAULT NULL COMMENT 'Kode akun pada level 5',
  PRIMARY KEY (`id_perkiraan`),
  KEY `idx_perkiraan_kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Daftar akun perkiraan (chart of accounts) bertingkat';

-- --------------------------------------------------------

--
-- Table structure for table `anggota`
--

DROP TABLE IF EXISTS `anggota`;
CREATE TABLE IF NOT EXISTS `anggota` (
  `id_anggota` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik member',
  `tanggal_masuk` date NOT NULL COMMENT 'Tanggal bergabung sebagai member',
  `nama` varchar(255) NOT NULL COMMENT 'Nama lengkap member',
  `email` varchar(255) DEFAULT NULL COMMENT 'Alamat email member',
  `kontak` varchar(20) DEFAULT NULL COMMENT 'Nomor telepon/WhatsApp member',
  `foto` varchar(255) DEFAULT NULL COMMENT 'Nama file foto member',
  `status` varchar(20) NOT NULL COMMENT 'Status member: Aktif, Keluar',
  PRIMARY KEY (`id_anggota`),
  KEY `idx_anggota_nama` (`nama`),
  KEY `idx_anggota_kontak` (`kontak`),
  KEY `idx_anggota_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Data member/pelanggan butik (sebelumnya anggota koperasi)';

-- --------------------------------------------------------

--
-- Table structure for table `auto_jurnal`
--

DROP TABLE IF EXISTS `auto_jurnal`;
CREATE TABLE IF NOT EXISTS `auto_jurnal` (
  `id_auto_jurnal` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik aturan jurnal otomatis',
  `kategori_transaksi` varchar(255) NOT NULL COMMENT 'Kategori transaksi yang memicu jurnal otomatis',
  `debet_id` int DEFAULT NULL COMMENT 'Akun sisi debet, merujuk akun_perkiraan.id_perkiraan',
  `debet_name` varchar(255) DEFAULT NULL COMMENT 'Salinan nama akun debet',
  `kredit_id` int DEFAULT NULL COMMENT 'Akun sisi kredit, merujuk akun_perkiraan.id_perkiraan',
  `kredit_name` varchar(255) DEFAULT NULL COMMENT 'Salinan nama akun kredit',
  PRIMARY KEY (`id_auto_jurnal`),
  KEY `idx_auto_jurnal_kategori` (`kategori_transaksi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Aturan pasangan akun debet/kredit untuk jurnal otomatis per kategori';

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

DROP TABLE IF EXISTS `barang`;
CREATE TABLE IF NOT EXISTS `barang` (
  `id_barang` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik barang',
  `kode_barang` varchar(50) NOT NULL COMMENT 'SKU/kode barang, dapat dipakai sebagai barcode',
  `nama_barang` varchar(255) NOT NULL COMMENT 'Nama barang',
  `kategori_barang` varchar(100) NOT NULL COMMENT 'Kategori barang (contoh: Dress, Kemeja, Aksesori)',
  `deskripsi_barang` text COMMENT 'Deskripsi barang',
  `satuan_barang` varchar(30) NOT NULL COMMENT 'Satuan utama barang (contoh: Pcs, Set)',
  `harga_beli` decimal(15,2) DEFAULT NULL COMMENT 'Harga beli / Pokok per satuan utama (Rp), dasar perhitungan HPP',
  `stok_barang` decimal(15,2) DEFAULT NULL COMMENT 'Jumlah stok saat ini dalam satuan utama',
  `stok_minimum` decimal(15,2) NOT NULL COMMENT 'Batas stok untuk memunculkan peringatan stok menipis',
  PRIMARY KEY (`id_barang`),
  UNIQUE KEY `kode_barang` (`kode_barang`),
  KEY `idx_barang_nama` (`nama_barang`),
  KEY `idx_barang_kategori` (`kategori_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Master barang/produk butik beserta stok terkini';

-- --------------------------------------------------------

--
-- Table structure for table `barang_bacth`
--

DROP TABLE IF EXISTS `barang_bacth`;
CREATE TABLE IF NOT EXISTS `barang_bacth` (
  `id_barang_bacth` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik batch',
  `id_barang` int NOT NULL COMMENT 'Barang pemilik batch, relasi ke barang.id_barang',
  `no_batch` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nomor batch/lot barang',
  `expired_date` date NOT NULL COMMENT 'Tanggal kedaluwarsa barang per nomor batch',
  `qty_batch` decimal(15,2) NOT NULL COMMENT 'Jumlah barang dalam satu nomor batch',
  `reminder_date` date NOT NULL COMMENT 'Tanggal mulai memunculkan pengingat kedaluwarsa',
  `status` enum('Terdaftar','Terjual','Rusak','Hilang','Lainnya') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Status keberadaan barang',
  PRIMARY KEY (`id_barang_bacth`),
  UNIQUE KEY `uq_batch_barang` (`id_barang`,`no_batch`),
  KEY `idx_batch_status_reminder` (`status`,`reminder_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Batch barang beserta tanggal kedaluwarsa';

-- --------------------------------------------------------

--
-- Table structure for table `barang_diskon`
--

DROP TABLE IF EXISTS `barang_diskon`;
CREATE TABLE IF NOT EXISTS `barang_diskon` (
  `id_barang_diskon` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik diskon',
  `id_barang` int NOT NULL COMMENT 'Barang yang didiskon, relasi ke barang.id_barang',
  `diskon` int NOT NULL COMMENT 'Besar diskon dalam persen (0-100)',
  `hanya_untuk_member` tinyint(1) NOT NULL COMMENT 'Ya/Tidak',
  `datetime_start` datetime NOT NULL COMMENT 'Tanggal dan jam diskon mulai berlaku',
  `datetime_end` datetime NOT NULL COMMENT 'Tanggal dan jam diskon berakhir',
  PRIMARY KEY (`id_barang_diskon`),
  KEY `idx_diskon_barang_periode` (`id_barang`,`datetime_start`,`datetime_end`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Diskon/promo barang per periode';

-- --------------------------------------------------------

--
-- Table structure for table `barang_foto`
--

DROP TABLE IF EXISTS `barang_foto`;
CREATE TABLE IF NOT EXISTS `barang_foto` (
  `id_barang_foto` int NOT NULL AUTO_INCREMENT,
  `id_barang` int NOT NULL,
  `caption_foto` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Caption foro(ex: Tampak Depan)',
  `file_foto` varchar(50) NOT NULL COMMENT 'Nama file foto',
  PRIMARY KEY (`id_barang_foto`),
  KEY `foto_to_barang` (`id_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `barang_harga`
--

DROP TABLE IF EXISTS `barang_harga`;
CREATE TABLE IF NOT EXISTS `barang_harga` (
  `id_barang_harga` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik harga jual',
  `id_barang` int NOT NULL COMMENT 'Barang, relasi ke barang.id_barang',
  `id_barang_kategori_harga` int NOT NULL COMMENT 'Kategori harga, relasi ke barang_kategori_harga.id_barang_kategori_harga',
  `harga` decimal(15,2) DEFAULT NULL COMMENT 'Harga jual per satuan utama (Rp)',
  PRIMARY KEY (`id_barang_harga`),
  UNIQUE KEY `idx_harga_barang_kategori` (`id_barang`,`id_barang_kategori_harga`),
  KEY `id_barang_kategori_harga` (`id_barang_kategori_harga`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Harga jual barang untuk setiap kategori harga';

-- --------------------------------------------------------

--
-- Table structure for table `barang_kategori_harga`
--

DROP TABLE IF EXISTS `barang_kategori_harga`;
CREATE TABLE IF NOT EXISTS `barang_kategori_harga` (
  `id_barang_kategori_harga` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik kategori harga',
  `kategori_harga` varchar(50) NOT NULL COMMENT 'Nama kategori harga (contoh: Retail, Member, Grosir)',
  `keterangan` varchar(255) DEFAULT NULL COMMENT 'Penjelasan kategori harga',
  PRIMARY KEY (`id_barang_kategori_harga`),
  UNIQUE KEY `uq_kategori_harga` (`kategori_harga`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Master kategori harga jual';

-- --------------------------------------------------------

--
-- Table structure for table `barang_satuan`
--

DROP TABLE IF EXISTS `barang_satuan`;
CREATE TABLE IF NOT EXISTS `barang_satuan` (
  `id_barang_satuan` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik satuan tambahan',
  `id_barang` int NOT NULL COMMENT 'Barang, relasi ke barang.id_barang',
  `satuan_multi` varchar(30) NOT NULL COMMENT 'Nama satuan tambahan (contoh: Lusin, Box)',
  `konversi_multi` decimal(15,2) DEFAULT NULL COMMENT 'Nilai konversi/isi untuk satuan tambahan',
  PRIMARY KEY (`id_barang_satuan`),
  KEY `id_barang` (`id_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Satuan tambahan (multi satuan) untuk setiap barang';

-- --------------------------------------------------------

--
-- Table structure for table `captcha`
--

DROP TABLE IF EXISTS `captcha`;
CREATE TABLE IF NOT EXISTS `captcha` (
  `id_captcha` char(36) NOT NULL COMMENT 'UUID captcha',
  `unique_code` varchar(10) NOT NULL COMMENT 'Kode captcha yang harus diketik pengguna',
  `timestamp_creat` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Tanggal dan jam captcha dibuat',
  `timestamp_expired` datetime NOT NULL COMMENT 'Tanggal dan jam captcha kedaluwarsa',
  PRIMARY KEY (`id_captcha`),
  KEY `idx_captcha_expired` (`timestamp_expired`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Kode captcha sementara untuk halaman login';

-- --------------------------------------------------------

--
-- Table structure for table `help`
--

DROP TABLE IF EXISTS `help`;
CREATE TABLE IF NOT EXISTS `help` (
  `id_help` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik artikel bantuan',
  `author` varchar(100) NOT NULL COMMENT 'Nama penulis artikel',
  `judul` varchar(255) NOT NULL COMMENT 'Judul artikel bantuan',
  `kategori` varchar(50) NOT NULL COMMENT 'Kelompok artikel bantuan',
  `deskripsi` longtext NOT NULL COMMENT 'Isi artikel, dapat berupa HTML',
  `datetime_creat` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Tanggal dan jam artikel dibuat',
  `datetime_update` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Tanggal dan jam artikel terakhir diubah',
  `status` varchar(15) NOT NULL COMMENT 'Status artikel: Publish, Draft',
  PRIMARY KEY (`id_help`),
  KEY `idx_help_status_kategori` (`status`,`kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Artikel bantuan/panduan penggunaan aplikasi';

-- --------------------------------------------------------

--
-- Table structure for table `jurnal`
--

DROP TABLE IF EXISTS `jurnal`;
CREATE TABLE IF NOT EXISTS `jurnal` (
  `id_jurnal` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik baris jurnal',
  `kategori` varchar(50) DEFAULT NULL COMMENT 'Sumber jurnal (contoh: Transaksi, Penjualan, Pembelian, Pembayaran)',
  `uuid` char(36) NOT NULL COMMENT 'Kode pengelompok baris debet dan kredit dalam satu pencatatan',
  `id_transaksi` int DEFAULT NULL COMMENT 'Sumber transaksi operasional, relasi ke transaksi.id_transaksi',
  `id_transaksi_jual_beli` char(36) DEFAULT NULL COMMENT 'Sumber jual beli, relasi ke transaksi_jual_beli.id_transaksi_jual_beli',
  `id_transaksi_pembayaran` char(36) DEFAULT NULL COMMENT 'Sumber pembayaran, relasi ke transaksi_pembayaran.id_transaksi_pembayaran',
  `tanggal` date NOT NULL COMMENT 'Tanggal transaksi',
  `kode_perkiraan` varchar(20) NOT NULL COMMENT 'Kode akun, merujuk akun_perkiraan.kode',
  `nama_perkiraan` varchar(255) NOT NULL COMMENT 'Salinan nama akun saat jurnal dicatat',
  `d_k` varchar(5) NOT NULL COMMENT 'Posisi jurnal: D = Debet, K = Kredit',
  `nilai` bigint DEFAULT NULL COMMENT 'Nilai jurnal (Rp)',
  PRIMARY KEY (`id_jurnal`),
  KEY `id_transaksi_jual_beli` (`id_transaksi_jual_beli`),
  KEY `id_transaksi` (`id_transaksi`),
  KEY `id_transaksi_pembayaran` (`id_transaksi_pembayaran`),
  KEY `idx_jurnal_uuid` (`uuid`),
  KEY `idx_jurnal_tanggal` (`tanggal`),
  KEY `idx_jurnal_akun_tanggal` (`kode_perkiraan`,`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Jurnal umum, sumber data buku besar dan laporan keuangan';

-- --------------------------------------------------------

--
-- Table structure for table `kas`
--

DROP TABLE IF EXISTS `kas`;
CREATE TABLE IF NOT EXISTS `kas` (
  `id_kas` int NOT NULL AUTO_INCREMENT COMMENT 'ID kas',
  `nama_kas` varchar(255) NOT NULL COMMENT 'Nama kas (Berangkas, Bank BRI, DLL)',
  `rekening_bank` varchar(255) DEFAULT NULL COMMENT 'Nama bank (jika rekening)',
  `rekening_no` varchar(255) DEFAULT NULL COMMENT 'Nomor rekening(jika rekening)',
  `rekening_an` varchar(255) DEFAULT NULL COMMENT 'nama pemilik rekening',
  PRIMARY KEY (`id_kas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `log`
--

DROP TABLE IF EXISTS `log`;
CREATE TABLE IF NOT EXISTS `log` (
  `id_log` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik log',
  `id_akses` int NOT NULL COMMENT 'Pengguna yang melakukan aktivitas, relasi ke akses.id_akses',
  `datetime_log` datetime NOT NULL COMMENT 'Waktu aktivitas UTC',
  `kategori_log` varchar(50) NOT NULL COMMENT 'Kelompok aktivitas (contoh: Login, Barang, Transaksi)',
  `deskripsi_log` text NOT NULL COMMENT 'Uraian aktivitas yang dilakukan',
  PRIMARY KEY (`id_log`),
  KEY `idx_log_akses_waktu` (`id_akses`,`datetime_log`),
  KEY `idx_log_waktu` (`datetime_log`),
  KEY `idx_log_kategori` (`kategori_log`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Jejak audit aktivitas pengguna';

-- --------------------------------------------------------

--
-- Table structure for table `lupa_password`
--

DROP TABLE IF EXISTS `lupa_password`;
CREATE TABLE IF NOT EXISTS `lupa_password` (
  `id_lupa_password` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik permintaan reset password',
  `id_akses` int NOT NULL COMMENT 'ID akun yang meminta reset password',
  `datetime_dibuat` datetime NOT NULL COMMENT 'Waktu permintaan dibuat (masih teks, mengikuti format script PHP)',
  `datetime_expired` datetime NOT NULL COMMENT 'Batas waktu kode berlaku (masih teks, mengikuti format script PHP)',
  `code_unik` varchar(255) NOT NULL COMMENT 'Kode unik pada tautan reset password',
  PRIMARY KEY (`id_lupa_password`),
  KEY `idx_lupa_akun` (`id_akses`),
  KEY `idx_lupa_kode` (`code_unik`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Permintaan reset password';

-- --------------------------------------------------------

--
-- Table structure for table `setting_autojurnal`
--

DROP TABLE IF EXISTS `setting_autojurnal`;
CREATE TABLE IF NOT EXISTS `setting_autojurnal` (
  `id_setting_autojurnal` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik pengaturan jurnal otomatis',
  `id_akses` int NOT NULL COMMENT 'Pengguna pemilik pengaturan, merujuk akses.id_akses',
  `trans_account1` int DEFAULT NULL COMMENT 'Set 1: akun transaksi, merujuk akun_perkiraan.id_perkiraan',
  `cash_account1` int DEFAULT NULL COMMENT 'Set 1: akun kas, merujuk akun_perkiraan.id_perkiraan',
  `debt_account1` int DEFAULT NULL COMMENT 'Set 1: akun utang, merujuk akun_perkiraan.id_perkiraan',
  `receivables_account1` int DEFAULT NULL COMMENT 'Set 1: akun piutang, merujuk akun_perkiraan.id_perkiraan',
  `trans_account2` int DEFAULT NULL COMMENT 'Set 2: akun transaksi, merujuk akun_perkiraan.id_perkiraan',
  `cash_account2` int DEFAULT NULL COMMENT 'Set 2: akun kas, merujuk akun_perkiraan.id_perkiraan',
  `debt_account2` int DEFAULT NULL COMMENT 'Set 2: akun utang, merujuk akun_perkiraan.id_perkiraan',
  `receivables_account2` int DEFAULT NULL COMMENT 'Set 2: akun piutang, merujuk akun_perkiraan.id_perkiraan',
  PRIMARY KEY (`id_setting_autojurnal`),
  KEY `idx_autojurnal_akses` (`id_akses`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Pengaturan akun jurnal otomatis untuk transaksi operasional';

-- --------------------------------------------------------

--
-- Table structure for table `setting_autojurnal_jual_beli`
--

DROP TABLE IF EXISTS `setting_autojurnal_jual_beli`;
CREATE TABLE IF NOT EXISTS `setting_autojurnal_jual_beli` (
  `id_autojurnal_jual_beli` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik pengaturan jurnal jual beli',
  `kategori` varchar(30) NOT NULL COMMENT 'Jenis transaksi: Penjualan, Pembelian, Retur Penjualan, Retur Pembelian',
  `debet` int DEFAULT NULL COMMENT 'Akun sisi debet, merujuk akun_perkiraan.id_perkiraan',
  `kredit` int DEFAULT NULL COMMENT 'Akun sisi kredit, merujuk akun_perkiraan.id_perkiraan',
  `hpp` int DEFAULT NULL COMMENT 'Akun harga pokok penjualan, merujuk akun_perkiraan.id_perkiraan',
  `persediaan` int DEFAULT NULL COMMENT 'Akun persediaan barang, merujuk akun_perkiraan.id_perkiraan',
  `utang_piutang` int DEFAULT NULL COMMENT 'Akun utang/piutang bila belum lunas, merujuk akun_perkiraan.id_perkiraan',
  PRIMARY KEY (`id_autojurnal_jual_beli`),
  KEY `idx_autojurnal_jb_kategori` (`kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Pengaturan akun jurnal otomatis untuk transaksi jual beli';

-- --------------------------------------------------------

--
-- Table structure for table `setting_email_gateway`
--

DROP TABLE IF EXISTS `setting_email_gateway`;
CREATE TABLE IF NOT EXISTS `setting_email_gateway` (
  `id_setting_email_gateway` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik pengaturan email',
  `email_gateway` varchar(255) DEFAULT NULL COMMENT 'Alamat email pengirim',
  `password_gateway` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'Password email harus di enkripsi dan dapat di deksripsi menggunakan kunci yang disimpan pada .env',
  `url_provider` varchar(255) DEFAULT NULL COMMENT 'Host SMTP penyedia email',
  `port_gateway` varchar(10) DEFAULT NULL COMMENT 'Port SMTP (contoh: 465, 587)',
  `nama_pengirim` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nama pengirim yang tampil pada email',
  `url_service` varchar(255) NOT NULL COMMENT 'URL layanan/API pengirim email',
  `status` tinyint(1) NOT NULL COMMENT 'Active / Inactive',
  PRIMARY KEY (`id_setting_email_gateway`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Pengaturan pengiriman email (SMTP/gateway)';

-- --------------------------------------------------------

--
-- Table structure for table `setting_general`
--

DROP TABLE IF EXISTS `setting_general`;
CREATE TABLE IF NOT EXISTS `setting_general` (
  `id_setting_general` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik pengaturan',
  `title_page` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama perusahaan',
  `kata_kunci` json NOT NULL COMMENT 'Kata kunci untuk meta keywords',
  `deskripsi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Deskripsi perusahan',
  `alamat_bisnis` text NOT NULL COMMENT 'Alamat butik, dapat dicetak pada struk/invoice',
  `email_bisnis` varchar(255) NOT NULL COMMENT 'Email resmi butik',
  `telepon_bisnis` varchar(20) NOT NULL COMMENT 'Nomor telepon butik',
  `logo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Logo perusahaan dalam mode 1:1',
  `logo_landscape` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Logo perusahaan rasio landscape',
  `base_url` varchar(255) NOT NULL COMMENT 'Alamat URL utama aplikasi',
  PRIMARY KEY (`id_setting_general`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Pengaturan umum aplikasi dan identitas butik';

-- --------------------------------------------------------

--
-- Table structure for table `stok_opename`
--

DROP TABLE IF EXISTS `stok_opename`;
CREATE TABLE IF NOT EXISTS `stok_opename` (
  `id_stok_opename` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik sesi stok opname',
  `tanggal` date NOT NULL COMMENT 'Tanggal pelaksanaan stok opname',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Status sesi: 1 = Selesai, 0 = Dalam Pengerjaan',
  PRIMARY KEY (`id_stok_opename`),
  KEY `idx_opename_tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Sesi pemeriksaan fisik stok (stok opname)';

-- --------------------------------------------------------

--
-- Table structure for table `stok_opename_barang`
--

DROP TABLE IF EXISTS `stok_opename_barang`;
CREATE TABLE IF NOT EXISTS `stok_opename_barang` (
  `id_stok_opename_barang` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik rincian stok opname',
  `id_stok_opename` int NOT NULL COMMENT 'Sesi stok opname, relasi ke stok_opename.id_stok_opename',
  `id_barang` int NOT NULL COMMENT 'Barang yang dihitung, relasi ke barang.id_barang',
  `stok_awal` decimal(15,2) DEFAULT NULL COMMENT 'Stok menurut sistem sebelum dihitung',
  `stok_akhir` decimal(15,2) DEFAULT NULL COMMENT 'Stok hasil perhitungan fisik',
  `stok_gap` decimal(15,2) DEFAULT NULL COMMENT 'Selisih antara stok sistem dan stok fisik',
  `harga_beli` decimal(15,2) DEFAULT NULL COMMENT 'Harga beli per satuan saat stok opname (Rp)',
  `jumlah` decimal(15,2) DEFAULT NULL COMMENT 'Nilai rupiah dari selisih stok',
  `keterangan` text COMMENT 'Keterangan apabila terdapat selisiih',
  PRIMARY KEY (`id_stok_opename_barang`),
  UNIQUE KEY `uq_opename_barang` (`id_stok_opename`,`id_barang`),
  KEY `to_so` (`id_stok_opename`),
  KEY `to_barang` (`id_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Rincian hasil stok opname per barang';

-- --------------------------------------------------------

--
-- Table structure for table `supplier`
--

DROP TABLE IF EXISTS `supplier`;
CREATE TABLE IF NOT EXISTS `supplier` (
  `id_supplier` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik supplier',
  `nama_supplier` varchar(255) NOT NULL COMMENT 'Nama supplier/pemasok',
  `alamat_supplier` text COMMENT 'Alamat lengkap supplier',
  `email_supplier` varchar(255) DEFAULT NULL COMMENT 'Alamat email supplier',
  `kontak_supplier` varchar(20) DEFAULT NULL COMMENT 'Nomor telepon/WhatsApp supplier',
  `rekening_bank` varchar(255) DEFAULT NULL COMMENT 'Rekening Supplier (Nama Bank)',
  `rekening_nomor` varchar(50) DEFAULT NULL COMMENT 'Rekening Supplier (Nomor Rekening)',
  `rekening_an` varchar(255) DEFAULT NULL COMMENT 'Rekening Supplier (Atas Nama)',
  PRIMARY KEY (`id_supplier`),
  KEY `idx_supplier_nama` (`nama_supplier`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Data supplier/pemasok barang';

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

DROP TABLE IF EXISTS `transaksi`;
CREATE TABLE IF NOT EXISTS `transaksi` (
  `id_transaksi` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik transaksi operasional',
  `uuid_transaksi` varchar(36) NOT NULL COMMENT 'Kode unik transaksi, penghubung ke transaksi_rincian',
  `id_transaksi_jenis` int DEFAULT NULL COMMENT 'Jenis transaksi, merujuk transaksi_jenis.id_transaksi_jenis',
  `nama_transaksi` varchar(255) NOT NULL COMMENT 'Salinan transaksi_jenis.nama saat transaksi dicatat',
  `kategori` varchar(255) NOT NULL COMMENT 'Salinan transaksi_jenis.kategori saat transaksi dicatat',
  `tanggal` datetime NOT NULL COMMENT 'Tanggal dan jam berlangsungnya transaksi',
  `jumlah` bigint DEFAULT NULL COMMENT 'Total nilai transaksi (Rp)',
  `pembayaran` bigint DEFAULT NULL COMMENT 'Nominal yang sudah dibayar (Rp)',
  `status` varchar(20) DEFAULT NULL COMMENT 'Status pembayaran: Lunas, Utang, Piutang',
  PRIMARY KEY (`id_transaksi`),
  KEY `id_transaksi_jenis` (`id_transaksi_jenis`),
  KEY `idx_transaksi_uuid` (`uuid_transaksi`),
  KEY `idx_transaksi_tanggal` (`tanggal`),
  KEY `idx_transaksi_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Header transaksi operasional di luar jual beli barang';

-- --------------------------------------------------------

--
-- Table structure for table `transaksi_bulk`
--

DROP TABLE IF EXISTS `transaksi_bulk`;
CREATE TABLE IF NOT EXISTS `transaksi_bulk` (
  `id_transaksi_bulk` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik baris keranjang',
  `id_akses` int NOT NULL COMMENT 'Pengguna pemilik keranjang, relasi ke akses.id_akses',
  `kategori` varchar(30) NOT NULL COMMENT 'Jenis transaksi: Penjualan, Pembelian, Retur Penjualan, Retur Pembelian',
  `id_barang` int NOT NULL COMMENT 'Barang, relasi ke barang.id_barang',
  `nama_barang` varchar(255) NOT NULL COMMENT 'Salinan nama barang saat dimasukkan ke keranjang',
  `satuan` varchar(30) NOT NULL COMMENT 'Satuan yang dipakai pada baris ini',
  `qty` decimal(15,2) DEFAULT NULL COMMENT 'Jumlah barang',
  `harga` decimal(15,2) DEFAULT NULL COMMENT 'Harga per satuan (Rp)',
  `ppn` decimal(15,2) DEFAULT NULL COMMENT 'Nilai PPN baris',
  `diskon` decimal(15,2) DEFAULT NULL COMMENT 'Nilai diskon baris',
  `subtotal` decimal(15,2) DEFAULT NULL COMMENT 'Total baris (Rp)',
  PRIMARY KEY (`id_transaksi_bulk`),
  KEY `idx_bulk_akses_kategori` (`id_akses`,`kategori`),
  KEY `id_barang` (`id_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Keranjang: rincian transaksi sementara sebelum disimpan';

-- --------------------------------------------------------

--
-- Table structure for table `transaksi_jenis`
--

DROP TABLE IF EXISTS `transaksi_jenis`;
CREATE TABLE IF NOT EXISTS `transaksi_jenis` (
  `id_transaksi_jenis` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik jenis transaksi',
  `nama` varchar(255) NOT NULL COMMENT 'Nama jenis transaksi (contoh: Sewa Toko, Listrik)',
  `kategori` varchar(255) NOT NULL COMMENT 'Kelompok jenis transaksi (contoh: Operasional, Gaji, Marketing)',
  `deskripsi` text COMMENT 'Penjelasan jenis transaksi',
  `id_akun_debet` int DEFAULT NULL COMMENT 'Akun sisi debet, merujuk akun_perkiraan.id_perkiraan',
  `id_akun_kredit` int NOT NULL COMMENT 'Akun sisi kredit, merujuk akun_perkiraan.id_perkiraan',
  PRIMARY KEY (`id_transaksi_jenis`),
  KEY `idx_jenis_debet` (`id_akun_debet`),
  KEY `idx_jenis_kredit` (`id_akun_kredit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Master jenis transaksi operasional beserta akun jurnalnya';

-- --------------------------------------------------------

--
-- Table structure for table `transaksi_jual_beli`
--

DROP TABLE IF EXISTS `transaksi_jual_beli`;
CREATE TABLE IF NOT EXISTS `transaksi_jual_beli` (
  `id_transaksi_jual_beli` char(36) NOT NULL COMMENT 'UUID transaksi jual beli',
  `id_anggota` int DEFAULT NULL COMMENT 'Member pembeli, relasi ke anggota.id_anggota; NULL jika bukan member',
  `id_supplier` int DEFAULT NULL COMMENT 'Supplier untuk pembelian, relasi ke supplier.id_supplier',
  `kategori` varchar(30) NOT NULL COMMENT 'Jenis transaksi: Penjualan, Pembelian, Retur Penjualan, Retur Pembelian',
  `tanggal` datetime NOT NULL COMMENT 'Tanggal dan jam transaksi',
  `subtotal` decimal(15,2) DEFAULT NULL COMMENT 'Jumlah seluruh baris sebelum diskon dan PPN (Rp)',
  `diskon` decimal(15,2) DEFAULT NULL COMMENT 'Total diskon (Rp)',
  `ppn` decimal(15,2) DEFAULT NULL COMMENT 'Total PPN (Rp)',
  `total` decimal(15,2) DEFAULT NULL COMMENT 'Total akhir yang harus dibayar (Rp)',
  `cash` decimal(15,2) DEFAULT NULL COMMENT 'Uang yang diterima/dibayarkan (Rp)',
  `kembalian` decimal(15,2) DEFAULT NULL COMMENT 'Uang kembalian (Rp)',
  `status` varchar(20) NOT NULL COMMENT 'Status pembayaran: Lunas, Kredit',
  PRIMARY KEY (`id_transaksi_jual_beli`),
  KEY `id_anggota` (`id_anggota`),
  KEY `id_supplier` (`id_supplier`),
  KEY `idx_jual_beli_kategori_tanggal` (`kategori`,`tanggal`),
  KEY `idx_jual_beli_tanggal` (`tanggal`),
  KEY `idx_jual_beli_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Header transaksi penjualan, pembelian, dan retur barang';

-- --------------------------------------------------------

--
-- Table structure for table `transaksi_jual_beli_rincian`
--

DROP TABLE IF EXISTS `transaksi_jual_beli_rincian`;
CREATE TABLE IF NOT EXISTS `transaksi_jual_beli_rincian` (
  `id_transaksi_jual_beli_rincian` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik rincian transaksi',
  `id_transaksi_jual_beli` char(36) NOT NULL COMMENT 'Header transaksi, merujuk transaksi_jual_beli.id_transaksi_jual_beli',
  `id_barang` int NOT NULL COMMENT 'Barang, merujuk barang.id_barang',
  `nama_barang` varchar(255) NOT NULL COMMENT 'Salinan nama barang saat transaksi terjadi',
  `satuan` varchar(30) NOT NULL COMMENT 'Satuan yang dipakai saat transaksi',
  `qty` decimal(15,2) NOT NULL COMMENT 'Jumlah barang',
  `hpp` decimal(15,2) DEFAULT NULL COMMENT 'Harga pokok saat transaksi (Rp), dasar perhitungan laba kotor',
  `harga` decimal(15,2) DEFAULT NULL COMMENT 'Harga per satuan saat transaksi (Rp)',
  `ppn` decimal(15,2) DEFAULT NULL COMMENT 'Nilai PPN baris',
  `diskon` decimal(15,2) DEFAULT NULL COMMENT 'Nilai diskon baris',
  `subtotal` decimal(15,2) DEFAULT NULL COMMENT 'Total baris (Rp)',
  PRIMARY KEY (`id_transaksi_jual_beli_rincian`),
  KEY `id_transaksi_jual_beli` (`id_transaksi_jual_beli`),
  KEY `id_barang` (`id_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Rincian barang pada setiap transaksi jual beli';

-- --------------------------------------------------------

--
-- Table structure for table `transaksi_pembayaran`
--

DROP TABLE IF EXISTS `transaksi_pembayaran`;
CREATE TABLE IF NOT EXISTS `transaksi_pembayaran` (
  `id_transaksi_pembayaran` char(36) NOT NULL COMMENT 'UUID pembayaran',
  `id_transaksi_jual_beli` char(36) NOT NULL COMMENT 'Transaksi yang dibayar, relasi ke transaksi_jual_beli.id_transaksi_jual_beli',
  `kategori` varchar(100) DEFAULT NULL COMMENT 'Jenis pembayaran (contoh: Pembayaran Piutang Penjualan)',
  `tanggal` datetime NOT NULL COMMENT 'Tanggal dan jam pembayaran',
  `jumlah` decimal(15,2) DEFAULT NULL COMMENT 'Nominal yang dibayar (Rp)',
  `datetime_creat` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Tanggal dan jam data dicatat ke sistem',
  PRIMARY KEY (`id_transaksi_pembayaran`),
  KEY `id_transaksi_jual_beli` (`id_transaksi_jual_beli`),
  KEY `idx_pembayaran_tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Pembayaran utang/piutang dari transaksi jual beli';

-- --------------------------------------------------------

--
-- Table structure for table `transaksi_ppn`
--

DROP TABLE IF EXISTS `transaksi_ppn`;
CREATE TABLE IF NOT EXISTS `transaksi_ppn` (
  `id_transaksi_ppn` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik PPN transaksi',
  `id_transaksi` int DEFAULT NULL COMMENT 'Transaksi terkait, merujuk transaksi.id_transaksi',
  `id_akses` int NOT NULL COMMENT 'Pengguna yang mencatat, merujuk akses.id_akses',
  `ppn_persen` int NOT NULL COMMENT 'Tarif PPN dalam persen',
  `ppn_rp` bigint NOT NULL COMMENT 'Nilai PPN (Rp)',
  PRIMARY KEY (`id_transaksi_ppn`),
  KEY `idx_ppn_transaksi` (`id_transaksi`),
  KEY `idx_ppn_akses` (`id_akses`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='PPN pada transaksi operasional';

-- --------------------------------------------------------

--
-- Table structure for table `transaksi_rincian`
--

DROP TABLE IF EXISTS `transaksi_rincian`;
CREATE TABLE IF NOT EXISTS `transaksi_rincian` (
  `id_transaksi_rincian` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik rincian transaksi',
  `id_transaksi` int DEFAULT NULL COMMENT 'Header transaksi, merujuk transaksi.id_transaksi',
  `uuid_transaksi` varchar(36) DEFAULT NULL COMMENT 'Kode unik transaksi, merujuk transaksi.uuid_transaksi',
  `rincian_transaksi` text COMMENT 'Uraian item transaksi',
  `harga` bigint DEFAULT NULL COMMENT 'Harga per satuan (Rp)',
  `qty` int DEFAULT NULL COMMENT 'Jumlah item',
  `satuan` varchar(100) DEFAULT NULL COMMENT 'Satuan item',
  `jumlah` bigint DEFAULT NULL COMMENT 'Total baris: harga x qty (Rp)',
  PRIMARY KEY (`id_transaksi_rincian`),
  KEY `id_transaksi` (`id_transaksi`),
  KEY `idx_rincian_uuid` (`uuid_transaksi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Rincian item pada transaksi operasional';

-- --------------------------------------------------------

--
-- Table structure for table `transaksi_setting`
--

DROP TABLE IF EXISTS `transaksi_setting`;
CREATE TABLE IF NOT EXISTS `transaksi_setting` (
  `id_transaksi_setting` int NOT NULL AUTO_INCREMENT COMMENT 'ID unik pengaturan transaksi',
  `id_akses` int NOT NULL COMMENT 'Pengguna pemilik pengaturan, merujuk akses.id_akses',
  `ppn` varchar(20) NOT NULL COMMENT 'Mode/status penggunaan PPN',
  `ppn_set_persen` int DEFAULT NULL COMMENT 'Tarif PPN bawaan dalam persen',
  PRIMARY KEY (`id_transaksi_setting`),
  KEY `idx_setting_akses` (`id_akses`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Pengaturan PPN transaksi untuk setiap pengguna';

--
-- Constraints for dumped tables
--

--
-- Constraints for table `akses_ijin`
--
ALTER TABLE `akses_ijin`
  ADD CONSTRAINT `ijin_to_akses` FOREIGN KEY (`id_akses`) REFERENCES `akses` (`id_akses`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `ijin_to_fitur` FOREIGN KEY (`id_akses_fitur`) REFERENCES `akses_fitur` (`id_akses_fitur`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `akses_login`
--
ALTER TABLE `akses_login`
  ADD CONSTRAINT `login_to_akses` FOREIGN KEY (`id_akses`) REFERENCES `akses` (`id_akses`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `akses_referensi`
--
ALTER TABLE `akses_referensi`
  ADD CONSTRAINT `referensi_to_entitas` FOREIGN KEY (`uuid_akses_entitas`) REFERENCES `akses_entitas` (`uuid_akses_entitas`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `referensi_to_fitur` FOREIGN KEY (`id_akses_fitur`) REFERENCES `akses_fitur` (`id_akses_fitur`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `barang_bacth`
--
ALTER TABLE `barang_bacth`
  ADD CONSTRAINT `batch_to_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `barang_diskon`
--
ALTER TABLE `barang_diskon`
  ADD CONSTRAINT `diskon_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `barang_foto`
--
ALTER TABLE `barang_foto`
  ADD CONSTRAINT `foto_to_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `barang_harga`
--
ALTER TABLE `barang_harga`
  ADD CONSTRAINT `harga_to_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `harga_to_kategori` FOREIGN KEY (`id_barang_kategori_harga`) REFERENCES `barang_kategori_harga` (`id_barang_kategori_harga`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `barang_satuan`
--
ALTER TABLE `barang_satuan`
  ADD CONSTRAINT `satuan_to_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `jurnal`
--
ALTER TABLE `jurnal`
  ADD CONSTRAINT `jurnal_to_jual_beli` FOREIGN KEY (`id_transaksi_jual_beli`) REFERENCES `transaksi_jual_beli` (`id_transaksi_jual_beli`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `jurnal_to_transaksi` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `jurnal_to_transaksi_pembayaran` FOREIGN KEY (`id_transaksi_pembayaran`) REFERENCES `transaksi_pembayaran` (`id_transaksi_pembayaran`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `log`
--
ALTER TABLE `log`
  ADD CONSTRAINT `log_to_akses` FOREIGN KEY (`id_akses`) REFERENCES `akses` (`id_akses`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `lupa_password`
--
ALTER TABLE `lupa_password`
  ADD CONSTRAINT `lp_to_akses` FOREIGN KEY (`id_akses`) REFERENCES `akses` (`id_akses`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `stok_opename_barang`
--
ALTER TABLE `stok_opename_barang`
  ADD CONSTRAINT `to_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `to_so` FOREIGN KEY (`id_stok_opename`) REFERENCES `stok_opename` (`id_stok_opename`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `transaksi_bulk`
--
ALTER TABLE `transaksi_bulk`
  ADD CONSTRAINT `bulk_to_akses` FOREIGN KEY (`id_akses`) REFERENCES `akses` (`id_akses`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `bulk_to_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `transaksi_jual_beli`
--
ALTER TABLE `transaksi_jual_beli`
  ADD CONSTRAINT `transaksi_to_anggota` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `transaksi_to_supplier` FOREIGN KEY (`id_supplier`) REFERENCES `supplier` (`id_supplier`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `transaksi_pembayaran`
--
ALTER TABLE `transaksi_pembayaran`
  ADD CONSTRAINT `pembayaran_transaksi` FOREIGN KEY (`id_transaksi_jual_beli`) REFERENCES `transaksi_jual_beli` (`id_transaksi_jual_beli`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
