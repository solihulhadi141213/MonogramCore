# Mapping

Dokumen ini berfungsi untuk melakukan mapping fitur berdasarkan kegunaannya agar agent dapat memahami project dengan cepat dan efisien.

## Directory Utama

Berikut ini penjelasan kegunaan dan fungsi tujuan directory utama project :

| Directory      | Kegunaan                                                                                                                                                                                                         |
| -------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `_Config`      | Kumpulan file konfigurasi dan helper global aplikasi (koneksi database dari `.env`, manajemen sesi & token login, profil user aktif, helper query/jurnal/log, captcha, serta pengaturan umum dan email gateway). |
| `_Database`    | Menyimpan skema struktur database standar (`Schema.sql`) dan daftar referensi kode fitur/izin akses default (`feature_role.json`) yang digunakan saat instalasi.                                                 |
| `_Page`        | Berisi seluruh modul fitur utama aplikasi (tampilan antarmuka, modal, proses backend CRUD/export/cetak, dan skrip JavaScript per modul) yang dikelompokkan per sub-direktori fitur.                              |
| `_Partial`     | Kumpulan komponen layout dan routing antarmuka modular (`Head.php`, `Menu.php`, `RoutingPage.php`, `RoutingJs.php`, `Modal.php`, `FooterJs.php`, header, notifikasi, dan footer copyright).                      |
| `assets`       | Menyimpan seluruh aset statis lokal aplikasi tanpa ketergantungan CDN, meliputi stylesheet CSS (`style.css`, `login.css`), font lokal (`fonts/`), gambar & favicon (`img/`), serta skrip JS global (`js/`).      |
| `node_modules` | Direktori dependensi pustaka frontend (Bootstrap, jQuery, ApexCharts, SweetAlert2, FullCalendar, Simple-DataTables, dll.) yang dikelola oleh NPM melalui `package.json`.                                         |
| `vendor`       | Direktori dependensi pustaka backend PHP (mPDF, PhpSpreadsheet, QR Code, Barcode Generator, FPDI) yang dikelola oleh Composer melalui `composer.json`.                                                           |
| `.agent`       | Direktori internal dokumentasi dan pedoman kerja AI Agent, meliputi rancangan prompt (`Prompt/`), standar gaya UI (`Style/`), dan dokumen skill/mapping (`Skill/`).                                              |

## Fitur Utama

Halaman fitur dicirikan dengan adanya pagetitle atau breadcrumb, card yang menampilkan tombol tambah atau filter serta tempat dimana data akan ditampilkan.
Berikut ini adalah directory file yang digunakan untuk menampilkan halaman fitur utama :

| Fitur                       | Directory                                       | Keterangan                                                                                                                                                                           |
| --------------------------- | ----------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Dashboard                   | `_Page\Dashboard\Dashboard.php`                 | Halaman utama setelah login; menampilkan Company Card, 4 Stat Card realtime dengan efek counter, grafik area penjualan & pembelian, serta daftar 10 transaksi terbaru.               |
| Member                      | `_Page\Anggota\AnggotaHome.php`                 | Halaman utama data member (via router `Anggota.php`); menampilkan breadcrumb, alert penjelasan, tombol export/import/filter/tambah, dan tabel member.                                  |
| Supplier                    | `_Page\Supplier\SupplierHome.php`               | Halaman utama data supplier (via router `Supplier.php`); menampilkan breadcrumb, alert penjelasan, tombol export/import/filter/tambah, dan tabel supplier.                              |
| Akun Perkiraan              | `_Page\AkunPerkiraan\AkunPerkiraan.php`         | Halaman utama pengelolaan daftar akun perkiraan akuntansi (hierarki level akun dan saldo normal) beserta tombol tambah akun utama.                                                   |
| Biaya Operasional           | `_Page\JenisTransaksi\JenisTransaksi.php`       | Halaman utama master kategori biaya operasional; menampilkan breadcrumb, tombol filter/tambah, dan tabel jenis transaksi.                                                            |
| Master Barang               | `_Page\Barang\BarangHome.php`                   | Halaman utama katalog & stok barang (via router `Barang.php`); menampilkan breadcrumb, tombol scan/opsi/filter/tambah, dan tabel barang.                                             |
| Kode Batch                  | `_Page\BarangExpired\BarangExpired.php`         | Halaman utama pengelolaan kode batch dan tanggal kedaluwarsa barang; menampilkan breadcrumb, filter, dan tabel batch.                                                                |
| Pembelian                   | `_Page\Pembelian\_PembelianHome.php`            | Halaman utama transaksi pembelian & retur (via router `Pembelian.php`); menampilkan breadcrumb, tombol export/filter/tambah, dan tabel pembelian.                                      |
| Penjualan                   | `_Page\Penjualan\_PenjualanHome.php`            | Halaman utama transaksi penjualan (POS) & retur (via router `Penjualan.php`); menampilkan breadcrumb, tombol export/filter/tambah, dan tabel penjualan.                                |
| Operasional                 | `_Page\Transaksi\TransaksiHome.php`             | Halaman utama transaksi pengeluaran/pemasukan operasional (via router `Transaksi.php`); menampilkan breadcrumb, tombol export/filter/tambah, dan tabel transaksi.                    |
| Transaksi Jual Beli         | `_Page\TransaksiJualBeli\TransaksiHome.php`     | Halaman utama transaksi jual beli gabungan (via router `TransaksiJualBeli.php`); menampilkan breadcrumb, filter, dan tabel transaksi.                                                |
| Pembayaran                  | `_Page\Pembayaran\PembayaranHome.php`           | Halaman utama pencatatan pembayaran transaksi (via router `Pembayaran.php`); menampilkan breadcrumb, filter/tambah, dan tabel pembayaran.                                            |
| Stok Opname                 | `_Page\StockOpename\StockOpenameHome.php`       | Halaman utama pencatatan sesi stok opname barang (via router `StockOpename.php`); menampilkan breadcrumb, tombol filter/tambah sesi, dan tabel sesi.                                 |
| Rekap Member                | `_Page\RekapAnggota\RekapAnggota.php`           | Halaman laporan rekapitulasi data dan aktivitas transaksi member.                                                                                                                    |
| Rekap Biaya Operasional     | `_Page\RekapTransaksi\RekapTransaksi.php`       | Halaman laporan rekapitulasi transaksi biaya operasional per periode.                                                                                                                |
| Rekap Penjualan/Pembelian   | `_Page\RekapJualBeli\RekapJualBeli.php`         | Halaman laporan rekapitulasi transaksi penjualan dan pembelian beserta ekspor PDF/Excel.                                                                                             |
| Jurnal                      | `_Page\Jurnal\Jurnal.php`                       | Halaman utama pencatatan dan pemantauan jurnal umum keuangan; menampilkan breadcrumb, tombol export/filter/tambah, dan tabel jurnal.                                                 |
| Buku Besar                  | `_Page\BukuBesar\BukuBesar.php`                 | Halaman laporan rincian mutasi buku besar per akun perkiraan.                                                                                                                        |
| Neraca Saldo                | `_Page\NeracaSaldo\NeracaSaldo.php`             | Halaman laporan neraca saldo debet/kredit dan saldo akhir per akun perkiraan.                                                                                                        |
| Laba/Rugi                   | `_Page\LabaRugi\LabaRugi.php`                   | Halaman laporan laba/rugi berdasarkan perbandingan akun pemasukan dan pengeluaran per periode.                                                                                       |
| Utang/Piutang               | `_Page\UtangPiutang\UtangPiutang.php`           | Halaman pemantauan dan pembayaran transaksi kredit (utang pembelian dan piutang penjualan).                                                                                          |
| Pengaturan Umum             | `_Page\SettingGeneral\SettingGeneral.php`       | Halaman pengaturan identitas butik (nama, deskripsi, alamat, email, telepon, base URL, logo).                                                                                        |
| Email Gateway               | `_Page\SettingService\SettingEmail.php`         | Halaman pengaturan konfigurasi server Email Gateway (juga tersedia `SettingService.php` untuk integrasi layanan lainnya).                                                            |
| Auto Jurnal                 | `_Page\AutoJurnal\AutoJurnal.php`               | Halaman pengaturan pemetaan akun otomatis untuk jurnal transaksi penjualan dan pembelian.                                                                                            |
| Kode Fitur (Akses Fitur)    | `_Page\AksesFitur\AksesFitur.php`               | Halaman utama pengelolaan master kode fitur aplikasi (`akses_fitur`); menampilkan breadcrumb, tombol filter/tambah, dan tabel fitur.                                                 |
| Level Akses (Entitas Akses) | `_Page\AksesEntitas\AksesEntitas.php`           | Halaman utama pengelolaan kelompok/role pengguna (`akses_entitas`); menampilkan breadcrumb, tombol filter/tambah, dan tabel level akses.                                           |
| Entitas Akses (Alternatif)  | `_Page\EntitasAkses\EntitasAksesHome.php`       | Halaman entitas akses alternatif (via router `EntitasAkses.php`); menampilkan breadcrumb, tombol filter/tambah, dan tabel entitas.                                                   |
| Akun Akses (Akses)          | `_Page\Akses\AksesHome.php`                     | Halaman utama akun akses pengguna (via router `Akses.php`); menampilkan breadcrumb, alert penjelasan, tombol filter/tambah, dan tabel akun akses.                                    |
| Log Aktivitas               | `_Page\Aktivitas\AktivitasUmum.php`             | Halaman utama log aktivitas pengguna (via router `Aktivitas.php`, bersama `AktivitasApis.php` dan `AktivitasEmail.php`).                                                             |
| Profil Saya                 | `_Page\MyProfile\MyProfile.php`                 | Halaman informasi profil, ubah password, dan daftar izin akses pengguna yang sedang login.                                                                                           |
| Bantuan / Dokumentasi       | `_Page\Help\Help.php`                           | Halaman pusat bantuan dan pengelolaan dokumentasi penggunaan aplikasi; menampilkan breadcrumb, tombol filter/tambah, dan daftar dokumentasi.                                         |
| Login & Reset Password      | `_Page\Login\Login.php`                         | Halaman autentikasi pengguna (`Login.php`) serta alur lupa dan reset password (`_Page\ResetPassword\FormLupaPassword.php`).                                                          |
| Logout                      | `_Page\Logout\ProsesLogout.php`                 | Proses penghapusan token sesi pada tabel `akses_login` dan pengalihan kembali ke `Login.php`.                                                                                        |
| Cetak Invoice               | `_Page\CetakInvoice\CetakInvoice.php`           | Endpoint untuk menghasilkan dan mencetak dokumen invoice transaksi dalam format PDF.                                                                                                 |
| Error / Akses Ditolak       | `_Page\Error\NoAccess.php`                      | Tampilan pemberitahuan apabila pengguna tidak memiliki izin akses pada suatu fitur atau halaman.                                                                                     |

## Routing Form Filter

Berikut ini adalah daftar file yang digunakan untuk routing form filter dinamis (menyesuaikan tipe input kata kunci pencarian berdasarkan dasar pencarian yang dipilih, dengan auto focus sesuai `.agentrules`) :

| Fitur                                | Directory                                                     |
| ------------------------------------ | ------------------------------------------------------------- |
| Akses                                | `_Page\Akses\FormFilter.php`                                  |
| Akses Fitur                          | `_Page\AksesFitur\FormFilter.php`                             |
| Member (Data Utama)                  | `_Page\Anggota\FormFilter.php`                                |
| Member (Riwayat Penjualan)           | `_Page\Anggota\FormFilterRiwayatPenjualan.php`                |
| Barang (Data Utama)                  | `_Page\Barang\FormFilterKeyword.php`                          |
| Barang (Riwayat Transaksi)           | `_Page\Barang\FormFilterKeywordRiwayatTransaksi.php`          |
| Kode Batch (Barang Expired)          | `_Page\BarangExpired\FormFilterKeyword.php`                   |
| Bantuan / Dokumentasi                | `_Page\Help\FormFilter.php`                                   |
| Biaya Operasional (Jenis Transaksi)  | `_Page\JenisTransaksi\FormFilter.php`                         |
| Jurnal                               | `_Page\Jurnal\FormFilter.php`                                 |
| Pembayaran                           | `_Page\Pembayaran\FormFilterKeyword.php`                      |
| Pembelian                            | `_Page\Pembelian\FormFilterKeyword.php`                       |
| Penjualan (Data Utama)               | `_Page\Penjualan\FormFilterKeyword.php`                       |
| Penjualan (Laporan Laba)             | `_Page\Penjualan\FormFilterKeywordLaba.php`                   |
| Stok Opname (Sesi)                   | `_Page\StockOpename\FormFilterKeywordSesi.php`                |
| Supplier (Data Utama)                | `_Page\Supplier\FormFilterKeyword.php`                        |
| Supplier (Riwayat Rincian Transaksi) | `_Page\Supplier\FormFilterKeywordRiwayatRincianTransaksi.php` |
| Supplier (Riwayat Transaksi)         | `_Page\Supplier\FormFilterKeywordRiwayatTransaksi.php`        |
| Transaksi Operasional                | `_Page\Transaksi\FormFilter.php`                              |
| Transaksi Jual Beli                  | `_Page\TransaksiJualBeli\FormFilterKeyword.php`               |
| Utang/Piutang (Penjualan)            | `_Page\UtangPiutang\FormFilterPenjualan.php`                  |
| Utang/Piutang (Riwayat Pembayaran)   | `_Page\UtangPiutang\FormFilterRiwayatPembayaran.php`          |

## Tabel Utama

Berikut ini adalah directory file yang digunakan untuk menampilkan tabel data pada halaman utama :

| Fitur                               | Directory                                           |
| ----------------------------------- | --------------------------------------------------- |
| Akses (Akun Akses)                  | `_Page\Akses\TabelAkses.php`                        |
| Entitas Akses (Level Akses)         | `_Page\AksesEntitas\TabelAksesEntitas.php`          |
| Akses Fitur (Kode Fitur)            | `_Page\AksesFitur\TabelAksesFitur.php`              |
| Aktivitas (Log Umum)                | `_Page\Aktivitas\TabelAktivitasUmum.php`            |
| Aktivitas (Log API)                 | `_Page\Aktivitas\TabelAktivitasApis.php`            |
| Aktivitas (Log Email)               | `_Page\Aktivitas\TabelAktivitasEmail.php`           |
| Akun Perkiraan                      | `_Page\AkunPerkiraan\TabelAkunPerkiraan.php`        |
| Anggota / Member                    | `_Page\Anggota\TabelAnggota.php`                    |
| Barang (Master Barang)              | `_Page\Barang\TabelBarang.php`                      |
| Kode Batch (Barang Expired)         | `_Page\BarangExpired\TabelBarangExpired.php`        |
| Buku Besar                          | `_Page\BukuBesar\TabelBukuBesar.php`                |
| Entitas Akses (Alternatif)          | `_Page\EntitasAkses\TabelEntitasAkses.php`          |
| Bantuan / Dokumentasi               | `_Page\Help\TabelDokumentasi.php`                   |
| Biaya Operasional (Jenis Transaksi) | `_Page\JenisTransaksi\TabelJenisTransaksi.php`      |
| Jurnal                              | `_Page\Jurnal\TabelJurnal.php`                      |
| Laba/Rugi                           | `_Page\LabaRugi\TabelLabaRugi.php`                  |
| Neraca Saldo                        | `_Page\NeracaSaldo\TabelNeracaSaldo.php`            |
| Pembayaran                          | `_Page\Pembayaran\TabelPembayaran.php`              |
| Pembelian                           | `_Page\Pembelian\TabelPembelian.php`                |
| Penjualan                           | `_Page\Penjualan\TabelPenjualan.php`                |
| Rekap Member                        | `_Page\RekapAnggota\TabelRekapAnggota.php`          |
| Rekap Penjualan/Pembelian           | `_Page\RekapJualBeli\TabelRekapJualBeli.php`        |
| Stok Opname (Sesi)                  | `_Page\StockOpename\TabelSesi.php`                  |
| Supplier                            | `_Page\Supplier\TabelSupplier.php`                  |
| Transaksi Operasional               | `_Page\Transaksi\TabelTransaksi.php`                |
| Transaksi Jual Beli                 | `_Page\TransaksiJualBeli\TabelTransaksi.php`        |
| Utang/Piutang (Penjualan/Pembelian) | `_Page\UtangPiutang\TabelUtangPiutangPenjualan.php` |
| Utang/Piutang (Riwayat Pembayaran)  | `_Page\UtangPiutang\TabelRiwayatPembayaran.php`     |

## Modal

Berikut ini adalah directory file yang digunakan untuk menampilkan modal (di-routing melalui `_Partial\Modal.php`) :

| Fitur                               | Directory                                     |
| ----------------------------------- | --------------------------------------------- |
| Akses (Akun Akses)                  | `_Page\Akses\ModalAkses.php`                  |
| Entitas Akses (Level Akses)         | `_Page\AksesEntitas\ModalAksesEntitas.php`    |
| Akses Fitur (Kode Fitur)            | `_Page\AksesFitur\ModalAksesFitur.php`        |
| Aktivitas (Log Aktivitas)           | `_Page\Aktivitas\ModalAktivitas.php`          |
| Akun Perkiraan                      | `_Page\AkunPerkiraan\ModalAkunPerkiraan.php`  |
| Anggota / Member                    | `_Page\Anggota\ModalAnggota.php`              |
| Auto Jurnal                         | `_Page\AutoJurnal\ModalAutoJurnal.php`        |
| Barang (Master Barang)              | `_Page\Barang\ModalBarang.php`                |
| Kode Batch (Barang Expired)         | `_Page\BarangExpired\ModalBarangExpired.php`  |
| Buku Besar                          | `_Page\BukuBesar\ModalBukuBesar.php`          |
| Entitas Akses (Alternatif)          | `_Page\EntitasAkses\ModalEntitasAkses.php`    |
| Bantuan / Dokumentasi               | `_Page\Help\ModalHelp.php`                    |
| Biaya Operasional (Jenis Transaksi) | `_Page\JenisTransaksi\ModalJenisTransaksi.php`|
| Jurnal                              | `_Page\Jurnal\ModalJurnal.php`                |
| Laba/Rugi                           | `_Page\LabaRugi\ModalLabaRugi.php`            |
| Logout (Global)                     | `_Page\Logout\ModalLogout.php`                |
| Profil Saya                         | `_Page\MyProfile\ModalMyProfile.php`          |
| Neraca Saldo                        | `_Page\NeracaSaldo\ModalNeracaSaldo.php`      |
| Pembayaran                          | `_Page\Pembayaran\ModalPembayaran.php`        |
| Pembelian                           | `_Page\Pembelian\ModalPembelian.php`          |
| Penjualan                           | `_Page\Penjualan\ModalPenjualan.php`          |
| Rekap Member                        | `_Page\RekapAnggota\ModalRekapAnggota.php`    |
| Rekap Penjualan/Pembelian           | `_Page\RekapJualBeli\ModalRekapJualBeli.php`  |
| Rekap Biaya Operasional             | `_Page\RekapTransaksi\ModalRekapTransaksi.php`|
| Pengaturan Umum                     | `_Page\SettingGeneral\ModalSettingGeneral.php`|
| Pengaturan Layanan / Email Gateway  | `_Page\SettingService\ModalSettingService.php`|
| Stok Opname                         | `_Page\StockOpename\ModalStockOpename.php`    |
| Supplier                            | `_Page\Supplier\ModalSupplier.php`            |
| Transaksi Operasional               | `_Page\Transaksi\ModalTransaksi.php`          |
| Transaksi Jual Beli                 | `_Page\TransaksiJualBeli\ModalTransaksi.php`  |
| Utang/Piutang                       | `_Page\UtangPiutang\ModalUtangPiutang.php`    |

## Javascript/Jquery Handler

Berikut ini adalah directory file javascript yang digunakan untuk handle tampilan dan proses pada setiap fitur (di-routing melalui `_Partial\RoutingJs.php` serta `Login.php`) :

| Fitur                               | Directory                                 |
| ----------------------------------- | ----------------------------------------- |
| Akses (Akun Akses)                  | `_Page\Akses\Akses.js`                    |
| Entitas Akses (Level Akses)         | `_Page\AksesEntitas\AksesEntitas.js`      |
| Akses Fitur (Kode Fitur)            | `_Page\AksesFitur\AksesFitur.js`          |
| Aktivitas (Log Aktivitas)           | `_Page\Aktivitas\Aktivitas.js`            |
| Akun Perkiraan                      | `_Page\AkunPerkiraan\AkunPerkiraan.js`    |
| Anggota / Member                    | `_Page\Anggota\Anggota.js`                |
| Auto Jurnal                         | `_Page\AutoJurnal\AutoJurnal.js`          |
| Barang (Master Barang)              | `_Page\Barang\Barang.js`                  |
| Kode Batch (Barang Expired)         | `_Page\BarangExpired\BarangExpired.js`    |
| Buku Besar                          | `_Page\BukuBesar\BukuBesar.js`            |
| Dashboard                           | `_Page\Dashboard\Dashboard.js`            |
| Entitas Akses (Alternatif)          | `_Page\EntitasAkses\EntitasAkses.js`      |
| Bantuan / Dokumentasi               | `_Page\Help\Help.js`                      |
| Biaya Operasional (Jenis Transaksi) | `_Page\JenisTransaksi\JenisTransaksi.js`  |
| Jurnal                              | `_Page\Jurnal\Jurnal.js`                  |
| Laba/Rugi                           | `_Page\LabaRugi\LabaRugi.js`              |
| Login & Reset Password              | `_Page\Login\login.js`                    |
| Profil Saya                         | `_Page\MyProfile\MyProfile.js`            |
| Neraca Saldo                        | `_Page\NeracaSaldo\NeracaSaldo.js`        |
| Pembayaran                          | `_Page\Pembayaran\Pembayaran.js`          |
| Pembelian                           | `_Page\Pembelian\Pembelian.js`            |
| Penjualan                           | `_Page\Penjualan\Penjualan.js`            |
| Rekap Member                        | `_Page\RekapAnggota\RekapAnggota.js`      |
| Rekap Penjualan/Pembelian           | `_Page\RekapJualBeli\RekapJualBeli.js`    |
| Rekap Biaya Operasional             | `_Page\RekapTransaksi\RekapTransaksi.js`  |
| Pengaturan Umum                     | `_Page\SettingGeneral\SettingGeneral.js`  |
| Pengaturan Layanan / Email Gateway  | `_Page\SettingService\SettingService.js`  |
| Stok Opname                         | `_Page\StockOpename\StockOpename.js`      |
| Supplier                            | `_Page\Supplier\Supplier.js`              |
| Transaksi Operasional               | `_Page\Transaksi\Transaksi.js`            |
| Transaksi Jual Beli                 | `_Page\TransaksiJualBeli\Transaksi.js`    |
| Utang/Piutang                       | `_Page\UtangPiutang\UtangPiutang.js`      |
