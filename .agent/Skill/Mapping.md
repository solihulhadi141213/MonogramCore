# Mapping Proyek MonogramCore

Dokumen ini memetakan direktori dan berkas berdasarkan fungsi aktualnya. Daftar `_Page` mengikuti inventaris repository saat diperbarui; nama berkas ditulis persis seperti di disk. Untuk menemukan halaman dan JavaScript yang dirutekan, lihat `_Partial/RoutingPage.php`, `_Partial/RoutingJs.php`, dan `_Partial/Modal.php`.

## Direktori utama

| Direktori | Fungsi |
|---|---|
| `_Config` | Koneksi, sesi, izin, pengaturan, notifikasi, dan helper aplikasi. |
| `_Database` | Skema basis data dan referensi role/fitur. |
| `_Page` | Halaman, form, modal, tabel, endpoint proses, ekspor, dan laporan per fitur. Rincian lengkap ada di bawah. |
| `_Partial` | Layout bersama dan router halaman, modal, serta JavaScript. |
| `assets` | CSS, JavaScript global, font, gambar, dan pustaka lokal. |
| `vendor` | Dependensi PHP Composer. |
| `node_modules` | Dependensi frontend NPM. |
| `.agent` | Prompt, aturan tampilan, skill, dan dokumentasi internal agent. |

## Peta fitur dalam `_Page`

| Fitur | Halaman / entry point | Kegunaan |
|---|---|---|
| Dashboard | `_Page/Dashboard/Dashboard.php` | Ringkasan butik, metrik, grafik, dan transaksi terbaru. |
| Hak akses | `_Page/Akses`, `_Page/AksesEntitas`, `_Page/AksesFitur` | Pengelolaan akun akses, level/entitas, kode fitur, dan relasi akses. |
| Aktivitas | `_Page/Aktivitas/Aktivitas.php` | Laporan audit aktivitas user per tahun atau bulan: grafik, periode, user, kategori, dan export. |
| Akun perkiraan | `_Page/AkunPerkiraan/AkunPerkiraan.php` | Pengelolaan akun utama dan akun anak. |
| Member | `_Page/Anggota/Anggota.php` | Daftar, detail, tambah, edit, hapus, import, dan export member. |
| Barang | `_Page/Barang/Barang.php` | Master barang, satuan multi, harga jual per kategori, stok, foto, dan cetak label barcode. |
| Kode batch | `_Page/BarangExpired/BarangExpired.php` | Pencatatan batch dan tanggal kedaluwarsa barang. |
| Diskon | `_Page/Diskon/Diskon.php` | Diskon barang per periode, untuk semua pembeli atau khusus member. |
| Dokumentasi | `_Page/Dokumentasi/Dokumentasi.php` | Petunjuk penggunaan aplikasi yang disimpan dalam file JSON. |
| Buku besar | `_Page/BukuBesar/BukuBesar.php` | Rincian mutasi akun dan cetak buku besar. |
| Biaya operasional | `_Page/BiayaOperasional/BiayaOperasional.php` | Master jenis biaya operasional. |
| Cetak invoice | `_Page/CetakInvoice/CetakInvoice.php` | Render invoice langsung atau berdasarkan transaksi. |
| Error | `_Page/Error` | Halaman error, akses ditolak, halaman tidak ditemukan, dan status belum tersedia. |
| Bantuan | `_Page/Help/Help.php` | Tampilan dokumentasi untuk semua pengguna yang login. |
| Jurnal | `_Page/Jurnal/Jurnal.php` | Jurnal manual/otomatis, pencarian, perubahan, penghapusan, dan export. |
| Laba rugi | `_Page/LabaRugi/LabaRugi.php` | Laporan laba rugi dan cetak laporan. |
| Login | `_Page/Login/Login.php` | Form login dan autentikasi. |
| Logout | `_Page/Logout/ProsesLogout.php` | Mengakhiri sesi akses. |
| Profil | `_Page/MyProfile/MyProfile.php` | Identitas, foto, email, dan kata sandi pengguna aplikasi yang sedang login. |
| Neraca saldo | `_Page/NeracaSaldo/NeracaSaldo.php` | Laporan saldo akun dan cetak neraca. |
| Kategori harga | `_Page/KategoriHarga/KategoriHarga.php` | Master kategori harga jual barang. |
| Kas | `_Page/Kas/Kas.php` | Data kas tunai dan rekening bank perusahaan, export. |
| Mutasi kas | `_Page/MutasiKas/MutasiKas.php` | Pemindahan uang antar kas dan saldo awal kas. |
| Transaksi operasional | `_Page/TransaksiOperasional/TransaksiOperasional.php` | Pencatatan biaya operasional, rincian, pembayaran, dan utang. |
| Pembayaran | `_Page/Pembayaran/Pembayaran.php` | Pencatatan, konfirmasi, edit, hapus, dan export pembayaran. |
| Pembelian | `_Page/Pembelian/Pembelian.php` | Daftar dan detail pembelian serta retur pembelian. |
| Penjualan | `_Page/Penjualan/Penjualan.php` | Daftar, detail, nota, dan export penjualan serta retur, dan pengaturan PPN bawaan. |
| Rekap member | `_Page/RekapAnggota/RekapAnggota.php` | Rekap dan cetak data member. |
| Rekap jual beli | `_Page/RekapJualBeli/RekapJualBeli.php` | Rekap dan grafik transaksi penjualan/pembelian, ekspor PDF/Excel. |
| Rekap operasional | `_Page/RekapTransaksi/RekapTransaksi.php` | Grafik dan export rekap transaksi operasional. |
| Reset password | `_Page/ResetPassword` | Permintaan lupa password dan penyimpanan password baru. |
| Pengaturan umum | `_Page/SettingGeneral/SettingGeneral.php` | Identitas perusahaan/butik dan logo. |
| Email gateway | `_Page/SettingService/SettingService.php` | Daftar profil email gateway, profil aktif, password terenkripsi, dan uji kirim email (`Page=SettingEmail`). |
| Stok opname | `_Page/StockOpename/StockOpename.php` | Sesi stok opname, hasil hitung per barang, scan kode, export, lembar hitung, dan import. |
| Supplier | `_Page/Supplier/Supplier.php` | Data supplier, import/export, riwayat transaksi dan rincian barang. |
| Transaksi jual beli | `_Page/TransaksiJualBeli/TransaksiJualBeli.php` | Alur transaksi gabungan penjualan/pembelian, pembayaran, rincian, jurnal, dan hitungan. |
| Utang/piutang | `_Page/UtangPiutang/UtangPiutang.php` | Pemantauan transaksi kredit dan pencatatan pembayaran piutang/utang. |

## Inventaris berkas per fitur

Pada daftar berikut, kelompok `Halaman` adalah entry point/halaman pendukung; `Form dan modal` berisi tampilan input/detail; `Proses` berisi endpoint perubahan, export, cetak, atau kalkulasi; `Tabel/data` berisi tabel dan sumber data AJAX. Nama file di tiap kelompok dicantumkan lengkap agar rujukan tidak mengarah ke file lama yang sudah tidak ada.

### `_Page/Akses` — akun akses pengguna

- **Halaman, handler, dan modal:** `Akses.php`, `Akses.js`, `ModalAkses.php`.
- **Pendukung bersama** (dipakai juga oleh AksesFitur, AksesEntitas, dan MyProfile): `_FungsiAkses.php`, `_ValidasiRequest.php`.
- **Form:** `FormDetailAkses.php`, `FormEditAkses.php`, `FormEditLevelAkses.php`, `FormFilter.php`, `FormHapusAkses.php`, `FormLogAkses.php`, `FormUbahFotoAkses.php`, `FormUbahIzinAkses.php`, `FormUbahPassword.php`.
- **Proses dan tabel:** `ProsesEditAkses.php`, `ProsesEditLevelAkses.php`, `ProsesHapusAkses.php`, `ProsesTambahAkses.php`, `ProsesUbahFotoAkses.php`, `ProsesUbahIzinAkses.php`, `ProsesUbahPassword.php`, `TabelAkses.php`.

### `_Page/AksesEntitas` — relasi akun dengan entitas akses

- **Halaman dan handler:** `AksesEntitas.php`, `AksesEntitas.js`.
- **Form dan modal:** `FormDetailEntitias.php`, `FormEditAksesEntitas.php`, `FormHapusAksesEntitas.php`, `ModalAksesEntitas.php`, `_FieldEntitas.php`.
- **Proses dan tabel:** `ProsesEditAksesEntitas.php`, `ProsesHapusAksesEntitas.php`, `ProsesTambahAksesEntitas.php`, `TabelAksesEntitas.php`, `_InputEntitas.php`.

### `_Page/AksesFitur` — daftar kode fitur dan izin

- **Halaman dan handler:** `AksesFitur.php`, `AksesFitur.js`.
- **Form dan modal:** `FormDetailFitur.php`, `FormEditFitur.php`, `FormFilter.php`, `FormHapusFitur.php`, `ModalAksesFitur.php`, `_FieldFitur.php`, `_RingkasanFitur.php`.
- **Proses dan tabel:** `ProsesEditFitur.php`, `ProsesHapusFitur.php`, `ProsesTambahFitur.php`, `TabelAksesFitur.php`, `_InputFitur.php`.

### `_Page/Aktivitas` — log dan pemantauan aktivitas

- **Halaman dan modal:** `Aktivitas.php` (grafik dan tiga card daftar), `ModalAktivitas.php` (pilihan periode dan tabel log), `Aktivitas.js`.
- **Data:** `DataAktivitas.php` (JSON grafik, periode, user, dan kategori), `TabelAktivitas.php` (JSON 10 baris setiap gulir).
- **Export:** `ProsesExportAktivitas.php` (Excel, atau CSV jika lebih dari 5.000 baris).
- **Pendukung, dipakai juga oleh MyProfile:** `_FungsiAktivitas.php` (data, tabel, dan export log), `_ModalAktivitas.php` (modal periode dan tabel log), serta `Aktivitas.js`.

### `_Page/AkunPerkiraan` — chart of accounts

- **Halaman dan handler:** `AkunPerkiraan.php`, `AkunPerkiraan.js`.
- **Form dan modal:** `FormDetailAkunPerkiraan.php`, `FormEditAkun.php`, `FormHapusAkun.php`, `FormTambahAkunPerkiraanAnak.php`, `ModalAkunPerkiraan.php`.
- **Proses:** `ProsesEditAkun.php`, `ProsesHapusAkun.php`, `ProsesTambahAkunPerkiraan.php`, `ProsesTambahAkunPerkiraanAnak.php`, `ProsesTambahAkunPerkiraanUtama.php`.
- **Tabel:** `TabelAkunPerkiraan.php`, `TabelAnakAkun.php` menampilkan akun dan hierarki akun anak.

### `_Page/Anggota` — member

- **Halaman dan handler:** `Anggota.php` merender halaman dan izin tombol; `Anggota.js` menangani filter, pagination, modal, dan request AJAX. Skrip dropzone berada di `assets/js/main.js`.
- **Modal:** `ModalAnggota.php` menyediakan filter, tambah, detail, edit, hapus, import, dan export.
- **Form AJAX:** `FormDetailAnggota.php`, `FormEditAnggota.php`, `FormHapusAnggota.php`, `FormExport.php`, `FormFilter.php`.
- **Proses:** `ProsesTambahAnggota.php`, `ProsesEditAnggota.php`, `ProsesHapusAnggota.php`, `ProsesImport.php`, `ProsesExportAnggota.php`.
- **Tabel dan template:** `TabelAnggota.php` menghasilkan daftar berpaginasi; `TemplateAnggota.xlsx` adalah template import member.

### `_Page/Barang` — master barang

- **Halaman dan handler:** `Barang.php`, `Barang.js`, `ModalBarang.php`.
- **Pendukung:** `_FieldBarang.php`, `_InputBarang.php`, `_RingkasanBarang.php`, `_UkuranLabel.php`.
- **Pendukung bersama** (untuk Kategori Harga, Master Barang, Kode Batch, dan Diskon): `_FungsiBarang.php` (format rupiah, stok satuan multi, harga per kategori, foto, penanda kedaluwarsa), `PilihanBarang.php` (sumber Select2 barang, 10 data per halaman).
- **Form:** `FormTambahBarang.php`, `FormDetailBarang.php`, `FormEditBarang.php`, `FormHapusBarang.php`, `FormCetakLabel.php`.
- **Proses dan tabel:** `ProsesTambahBarang.php`, `ProsesEditBarang.php`, `ProsesHapusBarang.php`, `ProsesCetakLabel.php` (PDF), `TabelBarang.php`, `TabelBatchBarang.php` (kode batch satu barang).
- **Stok bersama:** `_FungsiStok.php` (penguncian barang dan batch, perubahan stok beserta status batch, harga pokok rata-rata, batch yang dapat dijual) untuk fitur yang mengubah stok lewat transaksi.
- **Export dan import:** `FormExportBarang.php`, `ProsesExportBarang.php`, `ProsesTemplateBarang.php` (template mengikuti kategori harga), `ProsesImportBarang.php`, `_KolomImport.php` (susunan kolom template dan import), `_FungsiExcel.php` (fungsi bersama membaca dan mengirim file Excel).

### `_Page/BarangExpired` — kode batch dan tanggal kedaluwarsa

- **Halaman dan handler:** `BarangExpired.php`, `BarangExpired.js`, `ModalBarangExpired.php`.
- **Pendukung:** `_FungsiKodeBatch.php` (pilihan status, gabungan batch dan barang, peringatan stok), `_FieldKodeBatch.php`, `_InputKodeBatch.php`, `_RingkasanKodeBatch.php`, `_KolomImport.php`. Memakai juga `_FungsiBarang.php`, `_FungsiExcel.php`, dan `PilihanBarang.php` dari `_Page/Barang`.
- **Form dan tabel:** `FormTambahKodeBatch.php`, `FormDetailKodeBatch.php`, `FormEditKodeBatch.php`, `FormHapusKodeBatch.php`, `FormExportKodeBatch.php`, `TabelKodeBatch.php`.
- **Proses:** `ProsesTambahKodeBatch.php`, `ProsesEditKodeBatch.php`, `ProsesHapusKodeBatch.php`, `ProsesExportKodeBatch.php`, `ProsesTemplateKodeBatch.php`, `ProsesImportKodeBatch.php`.

### `_Page/BukuBesar` — buku besar

- `BukuBesar.php` dan `BukuBesar.js` membentuk halaman laporan dan handler; `ModalBukuBesar.php` menampilkan modal pilih/detail.
- `PilihAkunPerkiraan.php`, `TabelBukuBesar.php`, `FormDetailTransaksi.php` menyajikan akun dan transaksi; `ProsesCetakBukuBesar.php` menghasilkan dokumen cetak.

### `_Page/CetakInvoice` — invoice transaksi

- `CetakInvoice.php` menyiapkan endpoint cetak invoice; `CetakInvoiceByTransaksi.php` mengambil transaksi berdasarkan identitas transaksi yang diminta.

### `_Page/Dashboard` — ringkasan utama

- `Dashboard.php` merender dashboard; `Dashboard.js` memuat data dan memperbarui tampilan. `_ValidasiSesi.php` mewajibkan login pada semua berkas data. Angka penjualan, pembelian, dan biaya operasional berasal dari tabel `transaksi`.
- `CountOfBarang.php`, `CountOfPembelian.php`, `CountOfPenjualan.php`, `CountOfTransaksiOperasional.php` mengirim angka ringkasan.
- `ProsesHitungJualBeli.php` menyediakan agregasi penjualan/pembelian setelah dikurangi retur; `ShowTransaksiTerbaru.php` menampilkan aktivitas transaksi terbaru.

### `_Page/Diskon` — diskon barang per periode

- **Halaman dan handler:** `Diskon.php`, `Diskon.js`, `ModalDiskon.php`.
- **Pendukung:** `_FungsiDiskon.php` (sasaran, status, pembacaan waktu dan persen, tabel harga setelah diskon, penyimpanan dengan pemeriksaan periode), `_FieldDiskon.php`, `_FieldPeriodeDiskon.php` (persen, sasaran, dan periode, dipakai juga oleh diskon massal), `_InputDiskon.php`, `_RingkasanDiskon.php`. Memakai juga `_FungsiBarang.php` dan `PilihanBarang.php` dari `_Page/Barang`.
- **Form dan tabel:** `FormTambahDiskon.php`, `FormDetailDiskon.php`, `FormEditDiskon.php`, `FormHapusDiskon.php`, `FormDiskonMassal.php`, `PratinjauDiskon.php` (harga setelah diskon pada form), `TabelDiskon.php`.
- **Proses:** `ProsesTambahDiskon.php`, `ProsesEditDiskon.php`, `ProsesHapusDiskon.php`, `ProsesDiskonMassal.php`.

### `_Page/Dokumentasi` — petunjuk penggunaan aplikasi

- **Data:** `IndexDokumentasi.json` (tanpa database, akses langsung ditolak oleh `.htaccess`).
- **Halaman dan handler:** `Dokumentasi.php` (daftar), `_KelolaDokumentasi.php` (halaman isi konten, dibuka dengan parameter `id`), `KontenDokumentasi.php` (isi halaman tersebut), `Dokumentasi.js`, `ModalDokumentasi.php`.
- **Pendukung:** `_FungsiDokumentasi.php` (baca/tulis JSON dengan penguncian file dan penyaringan HTML), `_InputDokumentasi.php`, `_FieldDokumentasi.php`, `_RingkasanDokumentasi.php`.
- **Data utama:** `TabelDokumentasi.php`, `FormFilter.php`, serta `Form*` dan `Proses*` `Dokumentasi.php` untuk tambah, edit, dan hapus. Form dan proses edit juga melayani perubahan satu bagian (klik dua kali).
- **Isi konten:** `Form*` dan `Proses*` `Konten.php` untuk tambah, edit, dan hapus, serta `ProsesPindahKonten.php`.

### `_Page/Error` — keadaan dan pesan error

- `Error.php` menampilkan error umum; `NoAccess.php` menampilkan akses ditolak; `PageNotFound.php` menangani halaman yang tidak dikenal; `UnderConstruction.php` menandai halaman yang belum tersedia.

### `_Page/Help` — bantuan untuk semua pengguna

- `Help.php` menampilkan label kategori, card, dan paging; `_DetailHelp.php` menampilkan detail (parameter `id`). Keduanya hanya membaca data melalui `_Page/Dokumentasi/_FungsiDokumentasi.php`.
- `PilihanBantuan.php` melayani pencarian Select2 pada navbar (`_Partial/DashboardSearch.php`, skrip di `assets/js/main.js`).

### `_Page/Jurnal` — jurnal umum

- **Halaman dan UI:** `Jurnal.php`, `Jurnal.js`, `ModalJurnal.php`, `FormDetailJurnal.php`, `FormEditJurnal.php`, `FormEditJurnalManual.php`, `FormFilter.php`, `FormHapusJurnal.php`, `FormTambahJurnal.php`.
- **Proses:** `ProsesEditJurnal.php`, `ProsesEditJurnal_v3.php`, `ProsesExport.php`, `ProsesHapusJurnal.php`, `ProsesHapusJurnal_v3.php`, `ProsesTambahJurnal.php`.
- **Data:** `TabelJurnal.php` menampilkan daftar jurnal. Berkas dengan akhiran `_v3` adalah versi proses yang masih tersimpan terpisah; rujuk router/handler sebelum mengubahnya.

### `_Page/BiayaOperasional` — jenis biaya operasional

- **Halaman dan handler:** `BiayaOperasional.php`, `BiayaOperasional.js`, `ModalBiayaOperasional.php`.
- **Pendukung:** `_FungsiBiayaOperasional.php` (penguncian data dan salin nama ke transaksi), `_FieldBiayaOperasional.php`, `_InputBiayaOperasional.php`, `_RingkasanBiayaOperasional.php`. Memakai juga `_Page/Akses/_ValidasiRequest.php` dan `_FungsiAkses.php`.
- **Form:** `FormTambahBiayaOperasional.php`, `FormDetailBiayaOperasional.php`, `FormEditBiayaOperasional.php`, `FormHapusBiayaOperasional.php`.
- **Proses dan tabel:** `ProsesTambahBiayaOperasional.php`, `ProsesEditBiayaOperasional.php`, `ProsesHapusBiayaOperasional.php`, `TabelBiayaOperasional.php`.

### `_Page/KategoriHarga` — kategori harga jual

- **Halaman dan handler:** `KategoriHarga.php`, `KategoriHarga.js`, `ModalKategoriHarga.php`.
- **Pendukung:** `_FieldKategoriHarga.php`, `_InputKategoriHarga.php`, `_RingkasanKategoriHarga.php`. Memakai juga `_Page/Akses/_ValidasiRequest.php` dan `_FungsiAkses.php`.
- **Form:** `FormTambahKategoriHarga.php`, `FormDetailKategoriHarga.php`, `FormEditKategoriHarga.php`, `FormHapusKategoriHarga.php`.
- **Proses dan tabel:** `ProsesTambahKategoriHarga.php`, `ProsesEditKategoriHarga.php`, `ProsesHapusKategoriHarga.php`, `TabelKategoriHarga.php`.

### `_Page/Kas` — kas perusahaan

- **Halaman dan handler:** `Kas.php`, `Kas.js`, `ModalKas.php`.
- **Pendukung:** `_FungsiKas.php` (jumlah kas, penguncian, pengecekan, dan pilihan kas), `_FungsiTransaksi.php` (kode transaksi, metode pembayaran, dan cetak PDF); keduanya dipakai juga oleh fitur transaksi. `_FieldKas.php`, `_InputKas.php`, `_RingkasanKas.php`. Memakai juga `_Page/Akses/_ValidasiRequest.php` dan `_FungsiAkses.php`.
- **Form:** `FormTambahKas.php`, `FormDetailKas.php`, `FormEditKas.php`, `FormHapusKas.php`, `FormExportKas.php`.
- **Proses dan tabel:** `ProsesTambahKas.php`, `ProsesEditKas.php`, `ProsesHapusKas.php`, `ProsesExportKas.php`, `TabelKas.php`.

### `_Page/MutasiKas` — mutasi antar kas dan saldo awal

- **Halaman dan handler:** `MutasiKas.php`, `MutasiKas.js`, `ModalMutasiKas.php`.
- **Pendukung:** `_FungsiMutasiKas.php` (sumber data, validasi, dan pencatatan kas), `_FieldMutasiKas.php`, `DetailKasMutasi.php` (jumlah kas yang dipilih). Memakai juga `_Page/Kas/_FungsiKas.php`, `_Page/Kas/_FungsiTransaksi.php`, `_Page/Barang/_FungsiBarang.php`, dan fungsi bersama di `_Page/Akses`.
- **Form, proses, dan tabel:** `FormTambahMutasiKas.php`, `FormEditMutasiKas.php`, `FormDetailMutasiKas.php`, `FormHapusMutasiKas.php`, `ProsesTambahMutasiKas.php`, `ProsesEditMutasiKas.php`, `ProsesHapusMutasiKas.php`, `TabelMutasiKas.php`, `FormExportMutasiKas.php`, `ProsesExportMutasiKas.php` (Excel), `ProsesCetakMutasiKas.php` (PDF satu mutasi).

### `_Page/TransaksiOperasional` — transaksi biaya operasional

- **Halaman dan handler:** `TransaksiOperasional.php`, `TransaksiOperasional.js` (perhitungan form dan sub modal rincian), `ModalTransaksiOperasional.php`.
- **Pendukung:** `_FungsiTransaksiOperasional.php` (sumber data, validasi, dan penyimpanan), `_FieldTransaksiOperasional.php`, `PilihanOperasional.php` (Select2 supplier dan rincian), `DetailKasOperasional.php`. Memakai juga `_Page/Kas/_FungsiKas.php`, `_Page/Kas/_FungsiTransaksi.php`, dan `_Page/BiayaOperasional/FormDetailBiayaOperasional.php`.
- **Form, proses, dan tabel:** `FormDetailTransaksiOperasional.php`, `TabelTransaksiOperasional.php`, serta `Form` dan `Proses` untuk `TambahTransaksiOperasional.php`, `EditTransaksiOperasional.php`, dan `HapusTransaksiOperasional.php`.
- **Export dan cetak:** `FormExportTransaksiOperasional.php`, `ProsesExportTransaksiOperasional.php` (Excel dua sheet), `ProsesCetakTransaksiOperasional.php` (PDF).
- **Pembayaran:** `FormPembayaranOperasional.php` (daftar), `_FieldPembayaranOperasional.php`, `_FieldTempoOperasional.php`, serta `Form` dan `Proses` untuk `TambahPembayaranOperasional.php`, `EditPembayaranOperasional.php`, dan `HapusPembayaranOperasional.php`.

### `_Page/LabaRugi` — laporan laba rugi

- `LabaRugi.php` merender laporan; `LabaRugi.js` menangani kontrol UI; `ModalLabaRugi.php` berisi modal; `TabelLabaRugi.php` menyajikan data; `CetakLabaRugi.php` membuat versi cetak.

### `_Page/Login` — autentikasi

- `Login.php` menyediakan layar login; `login.js` menangani interaksi client; `ProsesLogin.php` memvalidasi kredensial dan membuat sesi login.

### `_Page/Logout` — keluar dari aplikasi

- `ModalLogout.php` berisi dialog konfirmasi; `ProsesLogout.php` menghapus sesi login dan mengarahkan ke halaman login.

### `_Page/MyProfile` — profil dan kredensial

- **Halaman, handler, dan modal:** `MyProfile.php`, `DetailProfile.php`, `MyProfile.js`, `ModalMyProfile.php`.
- **Aktivitas sendiri:** `DataAktivitasProfil.php`, `TabelAktivitasProfil.php`, `ProsesExportAktivitasProfil.php`, memakai berkas pendukung `_Page/Aktivitas`.
- **Form:** `FormUbahFotoProfil.php`, `FormUbahIdentitasProfil.php`, `FormUbahPasswordProfil.php`.
- **Proses:** `ProsesUbahFotoProfil.php`, `ProsesUbahIdentitasProfil.php`, `ProsesUbahPasswordProfil.php`.

### `_Page/NeracaSaldo` — neraca saldo

- `NeracaSaldo.php`, `NeracaSaldo.js`, `ModalNeracaSaldo.php` membentuk halaman dan interaksi; `TabelNeracaSaldo.php` menyusun saldo; `ProsesCetakNeraca.php` membuat dokumen cetak.

### `_Page/Pembayaran` — pembayaran

- **Halaman dan UI:** `Pembayaran.php`, `PembayaranHome.php`, `Pembayaran.js`, `ModalPembayaran.php`, `TambahPembayaran.php`, `EditPembayaran.php`, `ExportPembayaran.php`.
- **Form:** `FormDeletePembayaran.php`, `FormDetailPembayaran.php`, `FormEditPembayaran.php`, `FormFilterKeyword.php`, `FormKeywordAnggota.php`, `FormKeywordTransaksi.php`, `FormKonfirmasiAnggota.php`, `FormKonfirmasiSupplier.php`, `FormKonfirmasiTransaksi.php`, `FormPilihAnggota.php`, `FormPilihSupplier.php`, `FormPilihTransaksi.php`, `FormTambahPembayaran.php`.
- **Proses dan lookup:** `ProsesEditPembayaran.php`, `ProsesHapusPembayaran.php`, `ProsesSimpanPembayaran.php`, `PutGetIdAnggota.php`, `PutGetIdSupplier.php`, `PutGetMetode.php`, `PutIdTransaksi.php`.
- **Tabel:** `TabelPembayaran.php` menampilkan data pembayaran.

### `_Page/Pembelian` — pembelian dan retur pembelian

- **Halaman dan modal:** `Pembelian.php` (halaman daftar dan detail yang ditampilkan bergantian), `ModalPembelian.php`, `Pembelian.js` (navigasi tanpa reload melalui parameter `detail` pada alamat).
- **Pendukung:** `_FungsiPembelian.php` (sumber data, diskon persen atau rupiah, harga beli per satuan, batch baru), `_RingkasanPembelian.php` (isi bersama modal dan halaman detail). Memakai juga `_FungsiPenjualan.php`, `_FungsiStok.php`, dan `_FungsiTransaksiOperasional.php`.
- **Tabel dan detail:** `TabelPembelian.php`, `FormDetailPembelian.php` (modal), `DetailPembelian.php` (halaman). Detail supplier memakai `FormDetailSupplier.php` dari `_Page/Supplier`.
- **Tambah pembelian:** `FormTambahPembelian.php` (supplier dan pembayaran), `TabelKeranjangPembelian.php` (JSON rincian, total, dan peringatan), `FormRincianPembelian.php`, `IsianRincianPembelian.php`, `_IsianRincianPembelian.php`, `PilihanSupplier.php`. Aturan rincian sementara berada di `_FungsiKeranjangPembelian.php`, yang memakai fungsi umum dari `_Page/Penjualan/_FungsiKeranjang.php`.
- **Proses tambah:** `ProsesScanPembelian.php`, `ProsesRincianPembelian.php`, `ProsesHapusRincianPembelian.php`, `ProsesTambahPembelian.php`.
- **Edit dan hapus:** `ProsesEditPembelian.php` (form dan endpoint rincian sama dengan tambah, dibedakan oleh `id_transaksi`), `FormHapusPembelian.php`, `ProsesHapusPembelian.php`.
- **Pembayaran:** `FormPembayaranPembelian.php` (daftar), `FormTambahPembayaranPembelian.php`, `FormEditPembayaranPembelian.php`, `FormHapusPembayaranPembelian.php`, beserta `ProsesTambahPembayaranPembelian.php`, `ProsesEditPembayaranPembelian.php`, `ProsesHapusPembayaranPembelian.php`. Isian form memakai `_Page/Penjualan/_FieldPembayaranPenjualan.php`.
- **Nota dan export:** `NotaPembelian.php` (PDF A4), `FormExportPembelian.php`, `ProsesExportPembelian.php` (memakai `_Page/Barang/_FungsiExcel.php`).
- **Pemeriksaan data:** `PemeriksaanPembelian.php`, memakai `_Page/Penjualan/_PemeriksaanTransaksi.php`.
- **Retur pembelian:** `FormReturPembelian.php`, `PilihanReturPembelian.php` (Select2 pembelian), `IsianReturPembelian.php` (rincian dan isian), `HitungReturPembelian.php` (JSON nilai retur), `ProsesReturPembelian.php`, `FormHapusReturPembelian.php`, `ProsesHapusReturPembelian.php`. Perhitungannya memakai `AmbilInputRetur()` dari `_Page/Penjualan/_FungsiPenjualan.php`.
- **Data baru dari form:** `ProsesSupplierPembelian.php`, `FormBarangPembelian.php`, `ProsesBarangPembelian.php`; validasinya memakai `_InputSupplier.php` dan `_InputBarang.php`.

### `_Page/Penjualan` — penjualan dan retur penjualan

- **Halaman dan modal:** `Penjualan.php` (halaman daftar, tambah, dan detail yang ditampilkan bergantian), `ModalPenjualan.php`, `Penjualan.js` (navigasi tanpa reload melalui parameter `detail`, `tambah`, dan `edit` pada alamat).
- **Pendukung:** `_FungsiPenjualan.php` (sumber data, filter, rincian, retur terkait, PPN, diskon berlaku, satuan dan harga jual, nominal retur, sisa piutang), `_RingkasanPenjualan.php` (isi bersama modal dan halaman detail). Memakai juga `_FungsiStok.php` dari `_Page/Barang` dan `_FungsiTransaksiOperasional.php`.
- **Tabel dan detail:** `TabelPenjualan.php`, `FormDetailPenjualan.php` (modal), `DetailPenjualan.php` (halaman). Detail member memakai `FormDetailAnggota.php` dari `_Page/Anggota`.
- **Tambah penjualan:** `_FungsiKeranjang.php` (rincian sementara pada `transaksi_bulk`, perhitungan ulang, dan pemeriksaan stok), `FormTambahPenjualan.php`, `TabelKeranjangPenjualan.php` (JSON), `FormRincianPenjualan.php`, `IsianRincianPenjualan.php`, `_IsianRincianPenjualan.php`, `PilihanMember.php`, `ProsesRincianPenjualan.php`, `ProsesScanPenjualan.php`, `ProsesHapusRincianPenjualan.php` (hapus satu atau reset), `ProsesTambahPenjualan.php`. Pilihan barang memakai `PilihanBarang.php` dari `_Page/Barang`.
- **Edit penjualan:** memakai halaman dan berkas tambah di atas dengan `id_transaksi`; rincian disalin ke `transaksi_bulk` milik transaksi tersebut lalu disimpan `ProsesEditPenjualan.php`.
- **Hapus penjualan:** `FormHapusPenjualan.php`, `ProsesHapusPenjualan.php`.
- **Pembayaran penjualan dan retur:** `FormPembayaranPenjualan.php` (daftar), `_FieldPembayaranPenjualan.php`, `FormTambahPembayaranPenjualan.php`, `FormEditPembayaranPenjualan.php`, `FormHapusPembayaranPenjualan.php`, `ProsesTambahPembayaranPenjualan.php`, `ProsesEditPembayaranPenjualan.php`, `ProsesHapusPembayaranPenjualan.php`. Tanggal tempo memakai `_FieldTempoOperasional.php` dari `_Page/TransaksiOperasional`.
- **Retur penjualan:** `FormReturPenjualan.php`, `PilihanReturPenjualan.php` (Select2 penjualan), `IsianReturPenjualan.php` (rincian dan isian), `HitungReturPenjualan.php` (JSON nilai retur), `ProsesReturPenjualan.php`, `FormHapusReturPenjualan.php`, `ProsesHapusReturPenjualan.php`.
- **Nota:** `NotaSimplePenjualan.php` beserta `NotaSimplePenjualan.css` dan `NotaSimplePenjualan.js` (halaman HTML yang lebarnya mengikuti kertas, dengan zoom), `NotaBesarPenjualan.php` (PDF A4).
- **Export:** `FormExportPenjualan.php`, `ProsesExportPenjualan.php` (memakai `_Page/Barang/_FungsiExcel.php`).
- **Pemeriksaan data:** `PemeriksaanPenjualan.php` dan `_PemeriksaanTransaksi.php` yang dipakai bersama Pembelian (hanya membaca; mencocokkan jumlah, pembayaran, kas, retur, dan stok).
- **Pengaturan PPN:** `FormPengaturanPenjualan.php`, `ProsesPengaturanPenjualan.php`.

### `_Page/RekapAnggota` — laporan member

- `RekapAnggota.php`, `RekapAnggota.js`, `ModalRekapAnggota.php` adalah halaman, handler, dan modal.
- `TabelRekapAnggota.php` menyajikan rekap; `FormCetakDataRekap.php`, `ProsesCetakDataRekap.php` menyiapkan dan menghasilkan dokumen cetak.

### `_Page/RekapJualBeli` — rekap penjualan/pembelian

- `RekapJualBeli.php`, `RekapJualBeli.js`, `ModalRekapJualBeli.php` adalah halaman, handler, dan modal.
- `MenampilkanJudulGrafik.php`, `ProsesGrafikJualBeli.php`, `TabelRekapJualBeli.php` membentuk grafik dan tabel.
- `ProsesCetakExcel.php`, `ProsesCetakPdf.php` menghasilkan laporan unduhan.

### `_Page/RekapTransaksi` — rekap transaksi operasional

- `RekapTransaksi.php`, `RekapTransaksi.js`, `ModalRekapTransaksi.php` menangani halaman, interaksi, dan modal.
- `MenampilkanJudulGrafik.php`, `ProsesMenampilkanGrafikTransaksi.php`, `ProsesExportTransaksi.php` menyediakan judul/grafik dan export.

### `_Page/ResetPassword` — pemulihan akun

- `FormLupaPassword.php`, `FormResetPassword.php` menampilkan form pemulihan; `ProsesLupaPassword.php`, `ProsesResetPassword.php` menangani permintaan dan reset password.

### `_Page/SettingGeneral` — pengaturan identitas usaha

- `SettingGeneral.php`, `SettingGeneral.js`, `ModalSettingGeneral.php` membentuk halaman, handler, dan modal.
- `_ValidasiRequest.php` memeriksa sesi, izin, dan CSRF; `ProsesSettingGeneral.php` menyimpan data umum; `ProsesSettingImage.php` memproses logo 1:1 dan logo landscape.

### `_Page/SettingService` — email gateway

- **Halaman, handler, dan modal:** `SettingService.php`, `SettingService.js`, `ModalSettingService.php`.
- **Tabel dan form:** `TabelSettingEmail.php`, `FormFilter.php`, `FormDetailEmail.php`, `FormEditEmail.php`, `FormHapusEmail.php`.
- **Proses:** `ProsesTambahEmail.php`, `ProsesEditEmail.php`, `ProsesHapusEmail.php`, `ProsesLihatPassword.php` (membuka password dengan izin khusus), `ProsesTestSendEmail.php` (uji kirim memakai profil aktif).
- **Berkas pendukung (hanya di-include):** `_ValidasiRequest.php` memeriksa sesi, izin, CSRF, dan data; `_ValidasiForm.php` memeriksa isian; `_RingkasanEmail.php` menampilkan ringkasan profil.
- **Terkait di luar modul:** `_Config/SettingEmail.php` memuat profil aktif; `_Config/GlobalFunction.php` berisi `SendEmail()`, `EnkripsiPasswordEmail()`, dan `DekripsiPasswordEmail()`.

### `_Page/StockOpename` — stok opname

- **Halaman dan handler:** `StockOpename.php` (daftar sesi dan rincian sesi tampil bergantian), `StockOpename.js`, `ModalStockOpename.php`.
- **Pendukung:** `_FungsiStokOpname.php` (sumber data sesi dan rincian, status, serta penguncian), `_FieldSesiOpname.php`, `_RingkasanSesiOpname.php`, `_RingkasanRincianOpname.php`. Memakai juga `_Page/Akses/_ValidasiRequest.php`, `_FungsiAkses.php`, dan `_Page/Barang/_FungsiBarang.php`.
- **Form sesi:** `FormTambahSesiOpname.php`, `FormDetailSesiOpname.php`, `FormEditSesiOpname.php`, `FormHapusSesiOpname.php`.
- **Proses, tabel, dan detail sesi:** `ProsesTambahSesiOpname.php`, `ProsesEditSesiOpname.php`, `ProsesHapusSesiOpname.php`, `TabelSesiOpname.php`, `DetailSesiOpname.php`.
- **Selesaikan sesi:** `FormSelesaikanSesiOpname.php`, `ProsesSelesaikanSesiOpname.php` (memakai `SimpanSesi()` yang sama dengan form edit).
- **Rincian barang:** `TabelRincianOpname.php`, `FormDetailRincianOpname.php`, `FormEditRincianOpname.php` (isi hasil hitung), `FormHapusRincianOpname.php`, `ProsesEditRincianOpname.php` (insert atau update beserta stok barang), `ProsesHapusRincianOpname.php`, `CariBarangOpname.php` (scan kode). Form dan import memakai `SimpanHasilHitung()` yang sama.
- **Export, lembar hitung, dan import:** `FormExportRincianOpname.php`, `ProsesExportRincianOpname.php`, `FormLembarHitungOpname.php`, `ProsesLembarHitungOpname.php` (PDF), `ProsesTemplateHitungOpname.php`, `ProsesImportHitungOpname.php`. Memakai juga `_Page/Barang/_FungsiExcel.php`.

### `_Page/Supplier` — data supplier dan riwayat

- **Halaman/UI:** `Supplier.php` (izin dan pemilihan halaman), `SupplierHome.php`, `DetailSupplier.php`, `Supplier.js`, `ModalSupplier.php`, `ModalRiwayatSupplier.php`.
- **Pendukung:** `_FungsiSupplier.php` (kolom dan validasi), `_InputSupplier.php`, `_FieldSupplier.php`, `_RingkasanSupplier.php`, `_ValidasiRiwayat.php` (izin, parameter, dan syarat pencarian riwayat). Memakai juga `_Page/Akses/_ValidasiRequest.php` dan `_FungsiAkses.php`.
- **Form:** `FormTambahSupplier.php`, `FormDetailSupplier.php`, `FormEditSupplier.php`, `FormHapusSupplier.php`, `FormExportSupplier.php`, `FormFilterKeywordRiwayatTransaksi.php` (isian kata kunci untuk kedua riwayat).
- **Proses:** `ProsesTambahSupplier.php`, `ProsesEditSupplier.php`, `ProsesHapusSupplier.php`, `ProsesImportSupplier.php`, `ProsesExportSupplier.php`, `ProsesExportRiwayatRincianTransaksi.php`, `ProsesExportRiwayatTransaksi.php`.
- **Tabel, data, dan berkas:** `TabelSupplier.php`, `TabelRiwayatRincianTransaksi.php` (rincian barang pembelian dan retur), `TabelRiwayatTransaksi.php`, `_detail_supplier.php`, `Template-Supplier.xlsx`.

### `_Page/TransaksiJualBeli` — transaksi gabungan

- **Halaman/UI:** `Transaksi.php`, `TransaksiHome.php`, `Transaksi.js`, `ModalTransaksi.php`, `TambahTransaksi.php`, `EditTransaksi.php`, `DetailTransaksi.php`, `ExportTransaksi.php`.
- **Form dan pemilihan data:** `FormBatalkanTransaksi.php`, `FormDeletePembayaran.php`, `FormDeleteRincian.php`, `FormDeleteTransaksi.php`, `FormDetailPembayaran.php`, `FormDetailTransaksi.php`, `FormEditPembayaran.php`, `FormEditRincianBarang.php`, `FormEditRincianLainnya.php`, `FormFilterKeyword.php`, `FormHapusSemuaJurnal.php`, `FormHapusSemuaPembayaran.php`, `FormKategoriHarga.php`, `FormKunjungan.php`, `FormPasien.php`, `FormResetSettingAutoJurnal.php`, `FormSettingAutoJurnal.php`, `FormSupplier.php`, `FormTambahJurnal.php`, `FormTambahPembayaran.php`, `FormTambahPpn.php`, `FormTambahPpnEdit.php`, `FormTambahRincianBarang.php`, `FormTambahRincianLainnya.php`, `PilihSupplier.php`, `MenampilkanKonfirmasiAnggota.php`, `MenampilkanKonfirmasiSupplier.php`.
- **Hitungan dan jurnal:** `HitungJumlahRincian.php`, `HitungJumlahRincian2.php`, `HitungJumlahRincian3.php`, `HitungKembalian.php`, `HitungKembalianEdit.php`, `HitungPpnPersen.php`, `HitungPpnRp.php`, `PertimbangkanStatus.php`, `JurnalPembelianLunas.php`, `JurnalPembelianPiutang.php`, `JurnalPembelianUtang.php`, `JurnalPendaftaranLunas.php`, `JurnalPendaftaranPiutang.php`, `JurnalPendaftaranUtang.php`, `JurnalPenjualanLunas.php`, `JurnalPenjualanPiutang.php`, `JurnalPenjualanUtang.php`, `TombolAutoJurnal.php`.
- **Proses:** `ProsesBatalkanTransaksi.php`, `ProsesCariHargaBarang.php`, `ProsesEditPembayaran.php`, `ProsesEditRincianBarang.php`, `ProsesEditRincianLainnya.php`, `ProsesEditTransaksi.php`, `ProsesHapusPembayaran.php`, `ProsesHapusRincianTindakan.php`, `ProsesHapusSemuaJurnal.php`, `ProsesHapusSemuaPembayaran.php`, `ProsesHapusTransaksi.php`, `ProsesResetAutoJurnal.php`, `ProsesSettingAutoJurnal.php`, `ProsesTambahPembayaran.php`, `ProsesTambahPpn.php`, `ProsesTambahRincianBarang.php`, `ProsesTambahRincianLainnya.php`, `ProsesTambahRincianTindakan.php`, `ProsesTambahTransaksi.php`, `PutIdAnggota.php`, `PutIdSupplier.php`.
- **Tabel:** `TabelAnggota.php`, `TabelBarangTindakan.php`, `TabelJurnal.php`, `TabelPembayaran.php`, `TabelRincian.php`, `TabelSupplier.php`, `TabelTransaksi.php`.

### `_Page/UtangPiutang` — piutang dan utang transaksi

- `UtangPiutang.php`, `UtangPiutangHome.php`, `UtangPiutang.js`, `ModalUtangPiutang.php` menjadi halaman dan antarmuka.
- `FormDetailPembayaran.php`, `FormEditPembayaran.php`, `FormFilterPenjualan.php`, `FormFilterRiwayatPembayaran.php`, `FormHapusPembayaran.php`, `FormModeData.php`, `ListPembayaranPenjualanMultiple.php`, `RiwayatPembayaran.php` menyajikan form dan rincian pembayaran.
- `ProsesEditPembayaran.php`, `ProsesEportRiwayatPembayaran.php`, `ProsesHapusPembayaran.php`, `ProsesPembayaranPenjualanMultiple.php`, `ProsesPembayaranPiutangPenjualan.php` memproses pembayaran dan export.
- `TabelRiwayatPembayaran.php`, `TabelUtangPiutangPenjualan.php` menampilkan transaksi kredit dan riwayat pembayaran.

## Cara memelihara peta

- Perbarui daftar ketika berkas pada `_Page` ditambah, dipindahkan, atau dihapus.
- Pastikan nama halaman utama cocok dengan `_Partial/RoutingPage.php` dan nama JavaScript/modal cocok dengan router masing-masing.
- Kelompokkan file pendukung menurut kegunaan aktualnya; nama `Form`, `Tabel`, atau `Proses` saja tidak cukup jika tugas file berbeda.
- Berkas dengan nama mirip/typo yang masih ada tetap dicantumkan persis sampai developer menyetujui penggantian atau penghapusannya.