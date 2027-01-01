# MonogramCore

**Boutique Operations, Access & Ledger in One Core**

## Deskripsi Aplikasi

**MonogramCore** adalah aplikasi web manajemen operasional butik yang menyatukan kontrol akses pengguna, pengelolaan katalog dan stok barang, basis data member/anggota, pencatatan transaksi penjualan maupun pembelian, pengeluaran operasional, serta pelaporan keuangan dalam satu alur kerja terpusat.

Aplikasi ini dirancang agar kasir, admin gudang, akuntan, dan pemilik usaha dapat bekerja sesuai batas wewenang masing-masing tanpa kehilangan jejak audit antara pergerakan barang dan arus kas.

---

## Spesifikasi Sistem & Kebutuhan (_Requirements_)

Agar aplikasi dapat berjalan dengan optimal dan kompatibel, pastikan lingkungan server memenuhi spesifikasi berikut:

### 1. Lingkungan Server
- **PHP**: Minimal versi **8.1** (kompatibel hingga PHP 8.5)
- **Ekstensi PHP Wajib**:
  - `mysqli` (koneksi dan *prepared statement* database)
  - `gd` (pengolahan gambar/QR)
  - `mbstring` (pengolahan string multi-byte)
  - `curl` (pengiriman email/integrasi service eksternal)
  - `fileinfo` (validasi MIME type file unggahan)
  - `openssl` (enkripsi password email gateway dan client secret Google)
- **Database**: **MySQL 8.4** (minimal **MySQL 8.0.23**) atau **MariaDB** (diuji pada **11.4.9** dan **12.3.4**). Query wajib berjalan di keduanya: pakai `VALUES(kolom)` pada `ON DUPLICATE KEY UPDATE` dan `LOCK IN SHARE MODE`, bukan `VALUES (...) AS alias` dan `FOR SHARE`. Jangan mencampur parameter dengan teks di dalam fungsi SQL, misalnya `COALESCE(?, '')`; ubah nilai kosongnya di PHP. Collation `utf8mb4_0900_ai_ci` pada `Schema.sql` tidak dikenal MariaDB versi lama
  - Storage Engine: `InnoDB` (mendukung transaksi, *foreign key*, dan *row lock*)
  - Character Set & Collation: `utf8mb4` / `utf8mb4_0900_ai_ci`
- **Web Server**: Apache / Nginx (misal WAMP, XAMPP, Laragon, atau LAMP/LEMP)
- **Package Manager** (untuk instalasi dependensi):
  - **Composer**
  - **Node.js & NPM**

### 2. Dependensi & Pustaka

Seluruh pustaka dimuat secara lokal pada direktori `vendor/` (Composer) dan `node_modules/` (NPM) tanpa pemanggilan CDN eksternal.

#### PHP (`composer.json`)
- `chillerlan/php-qrcode` (`^6.0.1`)
- `mpdf/mpdf` (`^8.3.1`)
- `phpoffice/phpspreadsheet` (`^5.11.0`)
- `picqer/php-barcode-generator` (`^3.3`)
- `setasign/fpdi` (`^2.6.10`)

#### Frontend / JavaScript & CSS (`package.json`)
- **UI & Ikon**: `bootstrap` (`^5.3.8`), `mdb-ui-kit` (`^8.2.0`), `bootstrap-icons` (`^1.13.1`), `boxicons` (`^2.1.4`), `remixicon` (`^4.7.0`)
- **Utilitas & Interaksi**: `jquery` (`^3.7.1`), `jquery-mask-plugin` (`^1.14.16`), `sweetalert2` (`^11.17.2`), `simple-datatables` (`^9.0.3`), `select2` (`^4.2.0`), `marked` (`^15.0.7`)
- **Grafik & Kalender**: `apexcharts` (`^8.8.1`), `chart.js` (`^4.6.1`), `echarts` (`^6.1.0`), `@fullcalendar/core` (`^6.1.19`), `@fullcalendar/daygrid` (`^6.1.19`)
- **Editor, Ekspor & Scanner**: `quill` (`^2.0.3`), `html2canvas` (`^1.4.1`), `signature_pad` (`^5.0.4`), `jsqr` (`^1.4.0`)

---

## Daftar Fitur Aktif (_Active Features_)

- **Autentikasi & Keamanan**: `Login`, `Logout`, `ResetPassword`, `MyProfile`
- **Kontrol Akses (RBAC)**: `Akses`, `AksesEntitas`, `AksesFitur`, `Aktivitas`
- **Master Data & Inventori**: `KategoriHarga`, `Barang`, `BarangExpired`, `Diskon`, `StockOpename`, `Supplier`, `Kas`, `BiayaOperasional`, `Anggota`, `Riwayat`
- **Transaksi Operasional**: `Penjualan`, `Pembelian`, `MutasiKas`, `TransaksiOperasional`, `RekapitulasiTransaksi`
- **Akuntansi & Laporan Keuangan**: `Laporan`, `Riwayat`, `RekapBiayaOperasional`, `RekapPembelian`, `LaporanPembelianBarang`, `RekapPenjualan`, `LaporanKas`, `LaporanEstimasiLaba`, `LaporanLabaRugi`, `LaporanUtangPiutang`
- **Pengaturan & Utilitas**: `Dashboard`, `SettingGeneral`, `SettingService`, `SettingGoogle`, `Dokumentasi`, `Help`, `Version`, `Error`

### Halaman Login

Halaman login memakai tampilan berbasis kartu yang memuat logo, form email dan password, opsi tampilkan password, tombol login, tautan lupa password, dan copyright. Latar belakangnya menggabungkan gradasi hijau tua (`#134848` ke `#0C2C2C`) dengan tekstur garis kotak halus yang dibuat dengan CSS tanpa file gambar. Latar yang sama dipakai pada halaman lupa password dan reset password.

### Definisi Member

Member (tabel `anggota`) adalah pelanggan tetap butik yang dapat memperoleh diskon sesuai kebijakan pemilik usaha. Member bukan pengguna aplikasi: tidak memiliki akun, password, maupun halaman profil. Hanya pengguna pada tabel `akses` yang dapat login.

### Keamanan Password

Password akun pada tabel `akses` disimpan sebagai hash satu arah menggunakan `password_hash()` bawaan PHP (bcrypt) dengan salt acak untuk setiap akun. Aturan ini berlaku pada installer, tambah akses, ubah password akses, ubah password profil, dan reset password. Akun lama yang masih memakai hash MD5 tetap dapat login dengan password yang sama, lalu hash-nya diperbarui otomatis saat login pertama yang berhasil.

Password baru terdiri dari 6-64 karakter berupa huruf, angka, atau simbol tanpa spasi. Aturannya ada pada `PeriksaPasswordBaru()` di `_Config/GlobalFunction.php` dan dipakai oleh Akun Akses, Profil Saya, dan reset password. Mengubah password melalui Profil Saya memerlukan password lama.

Lupa password memerlukan satu profil email gateway aktif dan **Base URL** yang terisi di Pengaturan Umum. Permintaan dibatasi satu email per menit untuk setiap akun, dan jawaban di layar selalu sama untuk email terdaftar maupun tidak agar keberadaan akun tidak bocor. Kegagalan pengiriman dicatat pada log aktivitas. Kedua form memakai token CSRF, dan setelah password diganti semua sesi login lama akun tersebut dikeluarkan.

Tautan reset password berlaku satu hari dan hanya dapat digunakan satu kali. Database hanya menyimpan hash dari token tautan tersebut. Tambah akses memerlukan izin `Creat Akses Pengguna`, sedangkan mengubah password akun lain memerlukan izin `Update Akses Pengguna`.

### Pengaturan Umum

Halaman **Pengaturan > Pengaturan Umum** menyimpan identitas butik pada tabel `setting_general` (izin `Pengaturan Umum`). Nama butik, deskripsi, dan kata kunci dipakai pada judul serta metatag HTML. Kata kunci disimpan sebagai daftar JSON. **Base URL** dipakai pada tautan reset password.

- **Logo 1:1** tampil di dashboard. Bawaan: `assets/img/Company/Default-Logo.png`.
- **Logo landscape** tampil di header, login, lupa password, dan reset password. Bawaan: `assets/img/Ui/logo.png`.
- Kedua logo disimpan di `assets/img/Company` dengan nama unik, maksimal 2 MB, format JPG, PNG, GIF, atau WEBP. File lama dihapus setelah diganti.
- Kode lain memakai `$path_logo` dan `$path_logo_landscape` dari `_Config/SettingGeneral.php`.
- Upload logo memakai dropzone. Skripnya ada di `assets/js/main.js` dan dipakai bersama fitur member.
- Favicon bersifat statis di `assets/img/Favicon` dan tidak diatur dari aplikasi.

### Email Gateway

Halaman **Pengaturan > Email Gateway** mengelola profil pengiriman email: daftar dengan filter dan pagination, detail, tambah, edit, hapus, serta kirim email uji. Hanya satu profil yang dapat aktif; mengaktifkan satu profil akan menonaktifkan profil lain. Semua pengiriman email, termasuk tautan lupa password, memakai profil yang aktif.

Password email disimpan terenkripsi (AES-256-GCM) dengan kunci `EMAIL_ENCRYPTION_KEY` pada `.env`. Simpan cadangan kunci ini, karena password yang tersimpan tidak dapat dibuka jika kunci hilang atau berubah. URL service wajib menggunakan HTTPS, kecuali layanan di `localhost`.

Izin yang tersedia: `Pengaturan Email Gateway` (membuka daftar), `Detail Email Gateway`, `Tambah Email Gateway`, `Edit Email Gateway`, `Hapus Email Gateway`, `Uji Email Gateway`, dan `Kelola Password Email Gateway` (melihat serta mengubah password dan server tujuan). Setiap perubahan, pembukaan password, dan uji kirim yang berhasil dicatat pada log.

Untuk instalasi yang sudah berjalan, jalankan kembali `php install.php`, gunakan `.env` yang ada (`y`), lewati impor skema (`n`), lalu lanjutkan inisialisasi (`y`). Langkah ini membuat kunci enkripsi dan menambahkan izin baru untuk Admin.

### Login dengan Google

Halaman **Pengaturan > Kredensial Google** mengelola Client ID dan Client Secret dari Google Cloud Console. Hanya satu kredensial yang dapat aktif, dan kredensial aktif boleh dihapus. Client Secret dienkripsi dengan kunci yang sama seperti password email gateway; menampilkannya memerlukan izin `Lihat Client Secret Google` dan dicatat pada log. Izin lainnya: `Pengaturan Kredensial Google` (membuka daftar), `Detail Kredensial Google`, `Tambah Kredensial Google`, `Edit Kredensial Google`, dan `Hapus Kredensial Google`.

- **Persiapan:** isi **Base URL** pada Pengaturan Umum, lalu daftarkan `<Base URL>/_Page/Login/CallbackGoogle.php` sebagai *Authorized redirect URI*. Google hanya menerima HTTPS, kecuali untuk `localhost`.
- **Tombol Login dengan Google** hanya tampil jika ada kredensial aktif dan Base URL terisi.
- **Akun:** user masuk jika email Google yang sudah terverifikasi sama dengan email akun yang terdaftar. Akun baru tidak dibuat otomatis.
- **Instalasi yang sudah berjalan:** buat tabel `setting_google` dari `_Database/Schema.sql`, lalu jalankan `php install.php` seperti pada Email Gateway agar izin barunya terdaftar.

### Supplier

Fitur `Supplier` mengelola data pada tabel `supplier`: nama, kontak, email, alamat, dan rekening.

- **Daftar:** tiga digit terakhir kontak disensor, contoh `1234***`. Kontak lengkap tampil pada detail, form edit, dan file export. Kolom Rekening berisi `Tersedia` jika nomor rekening terisi.
- **Nama bank:** form tambah dan edit memakai Select2 dengan pilihan dari bank yang sudah dipakai supplier; nama bank baru dapat diketik langsung.
- **Import:** memakai `_Page/Supplier/Template-Supplier.xlsx`, maksimal 5 MB dan 5.000 baris. Baris yang tidak valid atau sudah terdaftar (nama, kontak, dan email sama) dilewati dan dilaporkan.
- **Export:** file XLSX berisi seluruh kolom supplier dan memerlukan izin `Export Supplier`.
- **Hapus:** transaksi milik supplier tetap tersimpan, tetapi tidak lagi terhubung ke data supplier.
- **Detail:** Jumlah Pembelian, Retur Pembelian, Utang Usaha (sisa yang belum dibayar), dan riwayat transaksi dibaca dari tabel `transaksi`. Riwayat rincian barang memuat barang dari transaksi pembelian dan retur.
- **Izin:** `Daftar Supplier`, `Detail Supplier` (termasuk riwayat transaksi), `Tambah Supplier`, `Edit Supplier`, `Hapus Supplier`, `Import Supplier`, dan `Export Supplier`.

Pada instalasi yang sudah berjalan, izin baru `Import Supplier` ditambahkan dengan menjalankan kembali `php install.php`: gunakan `.env` yang ada (`y`), lewati impor skema (`n`), lalu lanjutkan inisialisasi (`y`).

### Kategori Harga

Fitur `KategoriHarga` (`index.php?Page=KategoriHarga`) mengelola data pada tabel `barang_kategori_harga`, misalnya Retail, Grosir, atau Member. Setiap kategori menjadi pilihan harga jual pada master barang.

- **Nama kategori** maksimal 50 karakter dan tidak boleh duplikat, tanpa membedakan huruf besar dan kecil.
- **Keterangan** opsional. Pada tabel dipotong maksimal 20 karakter, teks lengkapnya ada di modal detail.
- **Hapus:** harga jual barang pada kategori tersebut ikut terhapus. Jumlah barang yang terdampak ditampilkan sebelum menghapus.
- **Izin:** `Daftar Kategori Harga`, `Detail Kategori Harga`, `Tambah Kategori Harga`, `Edit Kategori Harga`, dan `Hapus Kategori Harga`.

### Master Barang

Fitur `Barang` (`index.php?Page=Barang`) mengelola tabel `barang` beserta `barang_harga` dan `barang_satuan`.

- **Stok** hanya diisi saat tambah barang. Setelah itu stok berubah melalui transaksi dan stok opname, sehingga tidak ada pada form edit.
- **Stok menipis:** barang diberi penanda jika stoknya sama dengan atau kurang dari stok minimum. Kondisi ini dapat disaring melalui tombol filter.
- **Satuan multi:** konversi adalah isi satu satuan multi dalam satuan utama, sehingga stok satuan multi = stok / konversi. Contoh: 12 PCS dengan Box berkonversi 10 menjadi 1,2 Box. Konversi menerima maksimal dua angka desimal.
- **Harga jual** diisi per kategori harga dan boleh kosong jika barang tidak dijual pada kategori tersebut.
- **Daftar:** kolom No, Image (foto utama), Nama Barang, Kode, Kategori, Stok, Satuan, Harga Pokok, dan Opsi. Klik kode barang untuk membuka modal cetak label barcode jika memiliki izin `Cetak Label Barang`.
- **Harga pokok** pada daftar, detail, dan form edit hanya tampil untuk pengguna dengan izin `Lihat Harga Pokok`.
- **Hapus:** harga, satuan, foto, kode batch, diskon, dan rincian stok opname ikut terhapus. Rincian transaksi tetap disimpan karena memuat salinan nama barang.
- **Foto:** maksimal 5 foto per barang, masing-masing maksimal 2 MB (JPG, PNG, WEBP, GIF) dengan caption opsional. File disimpan di `assets/img/Barang` dengan nama acak dan tidak ikut Git. Foto utama adalah data dengan ID terkecil dan tampil sebagai gambar kecil pada tabel.
- **Cetak label:** menghasilkan PDF barcode Code 128 untuk satu atau beberapa barang sekaligus, dengan ukuran 50 x 30 mm, 40 x 30 mm, atau A4 tiga kolom. Harga dapat ditampilkan sesuai kategori harga. Maksimal 500 label sekali cetak.
- **Kode batch:** opsi pada setiap barang menampilkan daftar batch miliknya, 10 data per halaman, diurutkan dari yang paling cepat kedaluwarsa.
- **Export:** file Excel berisi No, Kode, Nama Barang, Kategori, Deskripsi, Harga Pokok, Stok, Stok Minimum, dan Satuan. Kolom Harga Pokok hanya disertakan jika pengguna memiliki izin `Lihat Harga Pokok`.
- **Import:** template dibuat saat diunduh, dengan satu kolom `Harga Jual` untuk setiap kategori harga. File maksimal 5 MB dan 5.000 baris. Baris yang tidak valid atau kode barangnya sudah terdaftar dilewati beserta alasannya.
- **Izin:** `Daftar Master Barang`, `Export Barang`, `Import Barang`, `Detail Barang`, `Tambah Barang`, `Edit Barang`, `Hapus Barang`, `Lihat Harga Pokok`, `Cetak Label Barang`, dan `Daftar Kode Batch`.

### Kode Batch

Fitur `BarangExpired` (`index.php?Page=BarangExpired`) mengelola nomor batch, tanggal kedaluwarsa, dan tanggal pengingat barang pada tabel `barang_bacth`.

- **No batch** harus unik pada barang yang sama dan dapat dibuat otomatis.
- **Tanggal:** expired date dan reminder date wajib diisi, dan reminder date tidak boleh melewati expired date. Batch berstatus Terdaftar diberi penanda `Segera Kedaluwarsa` atau `Kedaluwarsa` menurut tanggal lokal pengguna. Kondisi ini dapat disaring melalui tombol filter.
- **QTY** hanya rincian dan tidak mengubah stok. Jika total batch berstatus Terdaftar melebihi stok barang, data tetap disimpan dan pengguna diberi peringatan.
- **Status:** Terdaftar, Terjual, Rusak, Hilang, atau Lainnya.
- **Export dan import** memakai file Excel (`.xlsx`, maksimal 5 MB dan 5.000 baris). Baris yang tidak valid dilewati beserta alasannya.
- **Izin:** `Daftar Kode Batch`, `Detail Kode Batch`, `Tambah Kode Batch`, `Edit Kode Batch`, `Hapus Kode Batch`, `Import Kode Batch`, dan `Export Kode Batch`.

### Diskon

Fitur `Diskon` (`index.php?Page=Diskon`) mengelola diskon barang per periode pada tabel `barang_diskon`.

- **Besar diskon** adalah bilangan bulat 1 sampai 100 persen. Harga setelah diskon = harga jual - (harga jual x diskon / 100), dan ditampilkan untuk setiap kategori harga pada form serta detail.
- **Berlaku untuk** semua pembeli atau khusus member.
- **Periode** diisi dalam zona waktu pengguna dan disimpan dalam UTC. Waktu mulai termasuk periode, sedangkan waktu berakhir tidak. Periode untuk barang dan sasaran yang sama tidak boleh bertumpuk, tetapi diskon Semua dan Member boleh berjalan bersamaan.
- **Status** dihitung dari periode: Akan Datang, Berlangsung, atau Berakhir.
- **Diskon massal** membuat diskon yang sama untuk beberapa barang (maksimal 100) atau semua barang dalam satu kategori. Barang yang periodenya bertumpuk dilewati dan ditampilkan. Setiap barang mendapat data diskon sendiri, sehingga barang yang ditambahkan ke kategori itu setelahnya tidak ikut didiskon.
- Diskon diterapkan otomatis pada transaksi penjualan. Potongan di luar periode diskon dapat diisi melalui Diskon Manual pada rincian penjualan.
- **Izin:** `Daftar Diskon`, `Detail Diskon`, `Tambah Diskon`, `Edit Diskon`, dan `Hapus Diskon`.

### Keterkaitan Data Barang

- Perubahan kode, nama, satuan, dan harga jual barang langsung terlihat pada Kode Batch dan Diskon, karena keduanya membaca data barang terbaru.
- Menghapus kategori harga ikut menghapus harga jual pada kategori itu. Barang, kode batch, dan diskon tidak terhapus.
- Menghapus barang ikut menghapus harga, satuan, foto, kode batch, diskon, dan rincian stok opname. Rincian transaksi tetap disimpan.

### Kas

Fitur `Kas` (`index.php?Page=Kas`) mengelola data pada tabel `kas`: nama kas, nama bank, nomor rekening, dan nama pemilik rekening. Data rekening boleh kosong untuk kas tunai; jika diisi, nama bank dan nomor rekening harus lengkap.

- **Nomor rekening:** tiga digit terakhir disensor pada tabel, konfirmasi hapus, dan file export. Nomor lengkap hanya tampil pada detail dan form edit.
- **Nama bank:** memakai Select2 dengan pilihan dari bank yang sudah dipakai kas; nama bank baru dapat diketik langsung.
- **Export:** file XLSX berisi seluruh kolom kas dan memerlukan izin `Export Kas`.
- **Jumlah kas** dihitung dari tabel `transaksi_kas`: seluruh arah Masuk dikurangi arah Keluar. Kolom ini tampil pada daftar dan detail untuk pengguna dengan izin `Lihat Saldo Kas`.
- **Hapus:** kas yang sudah dipakai pada transaksi tidak dapat dihapus.
- **Izin:** `Daftar Kas`, `Detail Kas`, `Tambah Kas`, `Edit Kas`, `Hapus Kas`, `Export Kas`, dan `Lihat Saldo Kas`.

### Mutasi Kas

Fitur `MutasiKas` (`index.php?Page=MutasiKas`) mencatat pemindahan uang antar kas pada tabel `transaksi`, `transaksi_kas`, dan `transaksi_pembayaran`.

- **Kode** dibuat otomatis dan unik, contoh `MUT-20270101-A7K2M`.
- **Kas asal** harus cukup untuk nominal ditambah biaya transfer. Pengecekan memakai jumlah kas saat ini, dan data kas dikunci selama proses simpan.
- **Catatan kas** dihubungkan dengan pembayarannya melalui `transaksi_kas.id_transaksi_pembayaran`. Tanggal pembayaran mengikuti tanggal mutasi.
- **Biaya transfer** hanya dicatat pada `transaksi_kas` dengan keterangan `Biaya Transfer`, tidak masuk ke jumlah transaksi maupun pembayaran.
- **Saldo awal** diisi melalui checkbox pada form tambah, hanya untuk kas yang belum memiliki catatan. Dicatat dengan kategori `Saldo Awal` tanpa data pembayaran.
- **Tanggal dan jam** mengikuti zona waktu pengguna, disimpan dalam UTC, dan tidak boleh melebihi waktu sekarang.
- **Edit** ditolak jika kas asal tidak cukup. Jika kas lain menjadi minus, data baru disimpan setelah pengguna menyetujui peringatannya.
- **Hapus** ikut menghapus catatan kas dan pembayaran. Konfirmasinya menampilkan jumlah setiap kas setelah dihapus dan menandai yang minus.
- **Perubahan bersamaan:** edit dan hapus ditolak jika datanya sudah diubah pengguna lain sejak form dibuka.
- **Edit dan hapus saldo awal** juga memerlukan izin `Saldo Awal Kas`.
- **Export Excel** berisi seluruh data yang sesuai dengan filter tabel, dengan tanggal dalam zona waktu pengguna.
- **Cetak PDF** satu mutasi tersedia pada modal detail dan memakai izin `Detail Mutasi Kas`. Logo 1:1, nama, dan kontak diambil dari Pengaturan Umum.
- **Izin:** `Daftar Mutasi Kas`, `Detail Mutasi Kas`, `Tambah Mutasi Kas`, `Edit Mutasi Kas`, `Hapus Mutasi Kas`, `Export Mutasi Kas`, dan `Saldo Awal Kas`. Jumlah kas pada form tampil untuk pengguna yang boleh menambah atau mengubah mutasi.

### Transaksi Operasional

Fitur `TransaksiOperasional` (`index.php?Page=TransaksiOperasional`) mencatat pembayaran biaya seperti gaji, listrik, dan sewa pada tabel `transaksi`, `transaksi_rincian_operasional`, `transaksi_pembayaran`, `transaksi_kas`, dan `transaksi_tempo`.

- **Kode** dibuat otomatis dan unik, contoh `OP-20270101-A7K2M`.
- **Rincian** minimal satu baris. Qty boleh dua angka desimal, dan subtotal dibulatkan ke rupiah terdekat. Semua angka dihitung ulang di server.
- **Pembayaran:** kelebihan uang menjadi kembalian. Kekurangan menjadi `Utang` dan wajib memiliki tanggal tempo serta tanggal peringatan. Transaksi boleh disimpan tanpa pembayaran.
- **Kas** berkurang sebesar uang yang dibayar setelah dikurangi kembalian, dan ditolak jika jumlahnya tidak cukup.
- **Tempo:** utang ditandai Mendekati Tempo sejak tanggal peringatan dan Lewat Tempo setelah tanggal tempo. Keduanya tersedia pada filter status.
- **Edit** mengubah seluruh data transaksi dalam satu proses. Jika pembayarannya lebih dari satu, pembayaran hanya diubah melalui modal Pembayaran dan total tidak boleh kurang dari jumlah terbayar.
- **Hapus** ikut menghapus rincian, pembayaran, catatan kas, dan tempo. Konfirmasinya menampilkan jumlah kas setelah dihapus.
- **Export Excel** berisi dua sheet, yaitu transaksi dan rinciannya, sesuai filter tabel. **Cetak PDF** satu transaksi tersedia pada modal detail dan memakai izin `Detail`.
- **Modal Pembayaran** menampilkan riwayat pembayaran serta menambah cicilan, mengedit, dan menghapus pembayaran. Status, sisa utang, dan kas ikut menyesuaikan. Nominal tidak boleh melebihi sisa utang, dan tanggal tempo diminta jika transaksi kembali menjadi utang tetapi belum memiliki tempo.
- **Izin:** `Daftar`, `Detail`, `Tambah`, `Edit`, `Hapus`, `Export`, dan `Pembayaran Transaksi Operasional`. Detail biaya dari tabel memakai izin `Detail Biaya Operasional`.

### Penjualan dan Retur Penjualan

Tahap 1 menyiapkan struktur `transaksi_rincian`, `transaksi_bulk`, dan `transaksi_retur`, izin `Pembayaran Penjualan` dan `Pengaturan Penjualan`, serta fungsi hitung dan stok bersama. Rincian menyimpan salinan kode barang, harga beli, dan konversi satuan agar riwayat serta laba tidak berubah saat data barang diubah. Penjualan yang memiliki retur tidak dapat dihapus sebelum returnya dihapus.

Tahap 2 mengganti modul lama dengan halaman baru: daftar penjualan dan retur beserta filter, modal detail transaksi dan member, serta halaman detail. Perpindahan halaman memakai JavaScript tanpa reload, dan alamat `index.php?Page=Penjualan&detail=ID` ikut berubah sehingga tombol Kembali browser tetap berfungsi. PPN bawaan diatur melalui tombol Pengaturan PPN dan disimpan pada `transaksi_setting`.

Tahap 3 menambahkan form tambah penjualan dengan scan barcode, pilihan harga, satuan, dan batch, diskon otomatis, PPN, kembalian, serta piutang bertempo untuk member. Rincian sementara disimpan pada `transaksi_bulk` milik setiap pengguna sehingga tidak hilang saat halaman ditutup. Harga, diskon, PPN, dan stok dihitung ulang di server saat disimpan; transaksi ditolak jika stok tidak cukup atau totalnya berbeda dari yang tampil. Transaksi, rincian, stok, batch, PPN, pembayaran, kas, dan tempo disimpan dalam satu proses.

Form tambah dan edit terbagi menjadi card rincian barang, Informasi Transaksi, dan Pembayaran. Scan barcode memakai modal yang tetap terbuka agar beberapa barang dapat discan berurutan. Detail transaksi menampilkan Informasi Transaksi dan Ringkasan Transaksi berdampingan.

Form rincian memiliki isian **Diskon Manual** dalam rupiah untuk seluruh QTY baris tersebut. Nilainya ditambahkan setelah diskon otomatis, tidak boleh melebihi sisa nilai rincian, serta tetap dipertahankan saat barang discan lagi atau transaksi diedit. Keduanya tersimpan pada `transaksi_rincian.diskon_rp`, sehingga PPN, retur, nota, dan laporan ikut menyesuaikan.

Tahap 4 menambahkan pembayaran, edit, dan hapus penjualan. Piutang dapat dicicil melalui modal Pembayaran dengan izin `Pembayaran Penjualan`; pembeli umum tetap harus lunas. Saat diedit, barang yang tidak diganti mempertahankan harga dan harga belinya, sedangkan diskonnya dihitung ulang hanya jika member atau waktu transaksi diganti. Stok lama dikembalikan dan stok baru dikurangi dalam satu proses. Menghapus penjualan mengembalikan stok, batch, dan kas. Penjualan yang sudah memiliki retur tidak dapat diedit atau dihapus. Perubahan yang membuat kas minus membutuhkan persetujuan pengguna.

Tahap 5 menambahkan retur penjualan dengan izin `Retur Penjualan`. Satu retur berlaku untuk satu rincian penjualan dan QTY-nya tidak boleh melebihi sisa yang belum diretur. Nilainya dihitung server dari harga, diskon, dan PPN saat penjualan, lalu memotong piutang lebih dulu; sisanya dikembalikan dari kas, dan kekurangannya menjadi utang bertempo. Barang `Layak Jual` kembali ke stok dan batch asalnya, sedangkan `Rusak` hanya dicatat. Retur tidak dapat diedit, dan saat dihapus stok, kas, serta piutangnya dipulihkan. Nota dan export dikerjakan pada tahap berikutnya.

Tahap 6 menambahkan nota dan export. Nota Simple adalah halaman HTML yang lebarnya mengikuti ukuran kertas printer; ukuran hurufnya mengikuti lebar tersebut dan dapat diatur melalui zoom yang tersimpan pada browser. Nota Besar adalah PDF A4. Keduanya memakai izin `Cetak Invoice` dan tersedia pada menu opsi, detail transaksi, serta setelah penjualan tersimpan. Export Excel memakai izin `Export Penjualan`, mengikuti filter tabel, dan berisi sheet transaksi, rincian, serta retur.

Tahap 7 menambahkan tombol Pemeriksaan Data dengan izin `Detail Penjualan`. Fitur ini hanya membaca data, lalu menampilkan transaksi yang jumlah, PPN, pembayaran, kas, sisa tagihan, status, atau returnya tidak cocok, serta barang yang stoknya minus atau lebih kecil dari total batch.

Rencana lengkap ada di `.agent/Prompt/Penjualan.md`.

### Pembelian dan Retur Pembelian

Tahap 1 menambahkan kolom `nomor_faktur` pada `transaksi`, kolom batch baru pada `transaksi_bulk`, serta izin `Pembayaran Pembelian` dan `Cetak Pembelian`. Harga pokok barang dihitung dengan rata-rata tertimbang dari pembelian setelah diskon tanpa PPN.

Tahap 2 mengganti modul lama dengan halaman baru: daftar pembelian dan retur beserta filter, modal detail transaksi dan supplier, serta halaman detail melalui alamat `index.php?Page=Pembelian&detail=ID`.

Tahap 3 menambahkan form tambah pembelian dengan scan barcode, harga beli, diskon persen atau rupiah, batch yang ada atau batch baru, PPN, kembalian, serta utang bertempo. Supplier dan barang baru dapat disimpan langsung dari form sesuai izinnya. Form memberi peringatan jika nomor faktur supplier sudah tercatat atau harga jual lebih rendah daripada harga pokok baru. Saat disimpan, stok, batch, harga pokok rata-rata, kas, dan tempo diperbarui dalam satu proses. Barang yang di-scan memakai harga pokok sebagai harga awal, atau harga pembelian terakhir dari supplier jika pengguna tidak memiliki izin `Lihat Harga Pokok`.

Diskon Manual pada rincian pembelian diisi dalam rupiah (bawaan) atau persen.

Form tambah dan edit memakai susunan yang sama dengan Penjualan: card rincian barang, Informasi Transaksi, dan Pembayaran, dengan scan barcode melalui modal. Detail transaksi menampilkan Informasi Transaksi dan Ringkasan Transaksi berdampingan.

Tahap 4 menambahkan cicilan utang melalui modal Pembayaran, edit pembelian dengan rincian sementara yang terpisah, dan hapus pembelian. Edit dan hapus menyesuaikan stok, batch, harga pokok rata-rata, dan kas dalam satu proses, serta ditolak jika barangnya sudah terjual sehingga stok menjadi minus atau jika pembelian sudah memiliki retur. Batch yang menjadi kosong dan tidak dipakai transaksi lain ikut dihapus.

Tahap 5 menambahkan retur pembelian. Pengguna memilih pembelian asal, barang, dan QTY, lalu nilainya dihitung dari harga, diskon, dan PPN saat pembelian. Nilai retur memotong sisa utang lebih dulu dan selebihnya harus diterima penuh ke kas. Barang keluar dari stok dan batch asalnya, serta nilainya dikeluarkan dari harga pokok rata-rata. Retur ditolak jika stok atau batch tidak cukup, dan dapat dihapus untuk memulihkan stok, harga pokok, utang, dan kas.

Tahap 6 menambahkan nota A4 untuk pembelian dan retur (izin `Cetak Pembelian`) serta export Excel berisi sheet transaksi, rincian, dan retur sesuai filter tabel (izin `Export Pembelian`). Halaman detail Supplier kini menampilkan riwayat rincian barang beserta filter dan exportnya, dan kode transaksi dapat diklik untuk membuka detail pembelian.

Tahap 7 menambahkan tombol Pemeriksaan Data pada halaman Pembelian dengan izin `Detail Pembelian`, dengan pemeriksaan yang sama seperti pada Penjualan. Grafik bulanan Dashboard kini dikurangi retur penjualan dan retur pembelian pada bulan terjadinya retur, sama seperti kartunya. Penyimpanan keranjang Penjualan dan Pembelian juga tidak lagi mengunci keranjang pengguna lain.

Instalasi yang dibuat sebelum perubahan ini perlu menyesuaikan tabel `transaksi`, `transaksi_bulk`, dan `transaksi_retur` dengan `_Database/Schema.sql`; izin baru ditambahkan dengan menjalankan kembali `php install.php` tanpa mengimpor skema.

Rencana lengkap ada di `.agent/Prompt/Pembelian.md`.

### Biaya Operasional

Fitur `BiayaOperasional` (`index.php?Page=BiayaOperasional`) mengelola daftar jenis biaya pada tabel `biaya_operasional`, misalnya Sewa Toko, Listrik, atau Gaji.

- **Nama biaya** tidak boleh duplikat, tanpa membedakan huruf besar dan kecil.
- **Kategori** memakai Select2 dengan pilihan dari kategori yang sudah dipakai; kategori baru dapat diketik langsung.
- **Jumlah** adalah total `transaksi.jumlah` untuk biaya tersebut, termasuk transaksi yang belum lunas.
- **Edit dan hapus:** `transaksi.nama_biaya_operasional` ikut diperbarui dengan nama terakhir dalam satu proses. Menghapus biaya tidak menghapus transaksinya.
- **Izin:** `Daftar Biaya Operasional`, `Detail Biaya Operasional`, `Tambah Biaya Operasional`, `Edit Biaya Operasional`, dan `Hapus Biaya Operasional`.

### Log Aktivitas

Halaman Log Aktivitas menampilkan aktivitas user dari tabel `log` dengan izin `Log Aktivitas`. Periodenya tahunan (default tahun sekarang) atau bulanan, dan mengikuti zona waktu user.

- **Card:** grafik aktivitas, daftar per bulan (atau per tanggal pada periode bulanan), daftar user, dan daftar kategori.
- **Tabel:** klik salah satu baris card untuk melihat lognya, dimuat 10 baris setiap kali digulir.
- **Export:** seluruh log pada tabel tersebut. Sampai 5.000 baris berupa Excel, selebihnya berupa CSV dengan pemisah titik koma.
- **Login dan logout** dicatat pada kategori `Akses`, bersama reset password. Log ikut terhapus jika akun user dihapus.

### Profil Saya

Halaman Profil Saya menampilkan identitas, total aktivitas, dan izin akses pengguna yang sedang login. Identitas, foto, dan password diubah melalui tombol pada footer card.

Setiap pengguna juga dapat melihat grafik, daftar, tabel, dan export aktivitasnya sendiri tanpa izin `Log Aktivitas`. Datanya selalu dibatasi pada akun yang sedang login. Kodenya dipakai bersama halaman Log Aktivitas, sehingga aturan periode dan exportnya sama.

### Dokumentasi

Halaman Dokumentasi mengelola petunjuk penggunaan aplikasi. Datanya disimpan pada `_Page/Dokumentasi/IndexDokumentasi.json`, bukan di database, dan ikut version control sebagai bagian dari aplikasi.

- **Izin:** `Dokumentasi Sistem` untuk membaca, `Tambah Dokumentasi`, `Edit Dokumentasi` (termasuk mengelola isi konten), dan `Hapus Dokumentasi`. Pada aplikasi yang sudah terpasang, jalankan ulang `php install.php` untuk menambahkan izin baru.
- **Data utama:** judul (tidak boleh sama), kategori, author, tanggal, jam, dan deskripsi. Pada halaman isi konten, klik dua kali salah satunya untuk mengubahnya.
- **Isi konten:** ditulis per baris dengan editor Quill dan dapat diedit, dihapus, atau dipindah ke atas dan ke bawah. Gambar tidak diperbolehkan. HTML disaring di server sebelum disimpan dan saat ditampilkan.
- **Server:** pengguna web server harus dapat menulis file JSON tersebut. Berkas `.htaccess` pada folder yang sama menolak akses langsung ke file JSON; selain Apache, buat aturan yang setara.
- **Pembaruan:** dokumentasi yang diubah langsung di server mengubah file yang dilacak Git, jadi commit atau cadangkan sebelum `git pull`.

### Bantuan

Halaman Bantuan (`index.php?Page=Help`) menampilkan dokumentasi dari `IndexDokumentasi.json` untuk semua pengguna yang sudah login, tanpa izin khusus. Setiap dokumentasi langsung terlihat setelah disimpan pada menu Dokumentasi.

- **Halaman utama:** label kategori beserta jumlahnya dan 9 card per halaman, dari yang terbaru. Klik card untuk membuka detailnya. Tombol kembali membuka daftar dengan kategori dan halaman yang sama.
- **Pencarian navbar:** mencari pada judul, kategori, deskripsi, dan isi konten, mulai dari 2 karakter. Jika lebih dari satu kata, semuanya harus ditemukan.
- **Instalasi lama:** tabel `help` tidak dipakai lagi. Pastikan isinya sudah tidak diperlukan, lalu hapus dengan `DROP TABLE help`.

### Laporan

Setiap laporan memakai tampilan dan kode bersama pada `_Page/Laporan`. Tombol Periode memilih tahunan (baris tabel berupa bulan) atau bulanan (baris tabel berupa tanggal), dengan batas waktu sesuai zona waktu user. Periode tanpa transaksi tetap tampil dengan nilai 0.

- **Rekapitulasi Biaya Operasional** (`index.php?Page=RekapBiayaOperasional`): jumlah transaksi, jumlah biaya, yang sudah dibayar, dan yang belum dibayar. Pengelompokan memakai tanggal transaksi.
- **Laporan Pembelian Barang** (`Page=LaporanPembelianBarang`): riwayat pembelian dan retur pembelian per barang, berisi jumlah barang dalam satuan utama, nilai setelah diskon tanpa PPN, retur, dan pembelian bersih. Nilainya sama dengan Rekapitulasi Pembelian setelah PPN dikeluarkan. Izin: `Laporan Pembelian Barang`.
- **Rekapitulasi Pembelian dan Penjualan** (`Page=RekapPembelian`, `Page=RekapPenjualan`): jumlah transaksi, nilai termasuk PPN, retur, nilai bersih, dan PPN setelah dikurangi PPN retur. Retur dihitung pada tanggal retur, dan pada rincian nilainya ditulis minus.
- **Laporan Kas** (`Page=LaporanKas`): saldo awal, uang masuk, uang keluar, dan saldo akhir untuk satu kas atau semua kas, menurut tanggal pembayaran. Pada semua kas, mutasi antarkas tidak dihitung, sedangkan biaya transfernya dihitung keluar.
- **Laporan Estimasi Laba** (`Page=LaporanEstimasiLaba`): penjualan bersih dikurangi harga pokok, beserta margin. Penjualan bersih sudah dikurangi diskon dan retur tanpa PPN, sedangkan harga pokok memakai salinan saat transaksi. Retur barang rusak tidak mengurangi harga pokok.
- **Laporan Laba/Rugi** (`Page=LaporanLabaRugi`): estimasi laba dikurangi biaya operasional menurut tanggal transaksi, walaupun belum dibayar. Biaya transfer mutasi dan selisih stok opname belum dihitung, tetapi nilainya ditampilkan di bawah tabel.
- **Laporan Utang/Piutang** (`Page=LaporanUtangPiutang`): utang pembelian dan retur penjualan serta piutang penjualan. Kolom Baru adalah nilai yang belum dibayar saat transaksi dibuat, sedangkan kolom Sisa adalah sisanya saat ini. Rincian menandai transaksi yang melewati jatuh tempo.
- **Rincian:** klik baris tabel untuk membuka transaksinya, 10 baris setiap kali digulir. Kode transaksi membuka detailnya jika user memiliki izin.
- **Export:** tabel rekap ke Excel, sedangkan rincian ke Excel sampai 5.000 baris dan selebihnya ke CSV.
- **Izin:** satu izin untuk setiap laporan. Izin Laporan Estimasi Laba dan Laporan Laba Rugi membuat harga pokok barang ikut terlihat.
- **Instalasi lama:** izin laporan lama (Rekap Member, Rekap Stok Barang, Rekap Penjualan Pembelian, Jurnal, Buku Besar, Neraca Saldo, dan Bayar Utang Piutang) tidak dipakai lagi. Hapus melalui menu Kode Fitur, lalu tambahkan kode baru sesuai `_Database/feature_role.json`.

### Riwayat Transaksi per Data Master

Opsi **Riwayat Transaksi** pada dropdown baris tabel membuka modal berisi seluruh transaksi data tersebut, dari yang terbaru. Baris berikutnya dimuat saat tabel digulir. Retur tampil di antara transaksi lain dengan label merah dan nominal minus berwarna merah. Kode transaksi membuka detailnya jika user memiliki izin.

- **Member** (`Page=Anggota`): jumlah transaksi, total belanja, total diskon, dan sisa utang member. Tab Transaksi memuat PPN, pembayaran, dan sisa; tab Barang Dibeli memuat harga dan diskon setiap barang. Jika uang retur belum dikembalikan seluruhnya, utang toko kepada member tampil terpisah. Izin: `Riwayat Member`.
- **Supplier** (`Page=Supplier`): jumlah transaksi, total pembelian, biaya operasional yang memakai supplier tersebut, total diskon, dan sisa utang toko. Tab Barang Dibeli memuat harga dan diskon setiap barang. Riwayat dengan filter pada halaman detail supplier tetap tersedia, dan nama file exportnya memuat nama supplier. Izin: `Riwayat Supplier`.
- **Biaya Operasional** (`Page=BiayaOperasional`): jumlah transaksi, total biaya, yang sudah dibayar, dan sisa utang untuk satu jenis biaya. Tab Rincian memuat setiap rincian biaya. Izin: `Riwayat Biaya Operasional`.
- **Kas** (`Page=Kas`, opsi **Riwayat Mutasi**): setiap uang masuk dan keluar sebuah kas beserta kode transaksi, pihak, dan saldo berjalan. Pihak adalah member, supplier, biaya operasional, atau kas lawan pada mutasi. Tanggalnya memakai tanggal pembayaran sehingga angkanya sama dengan Laporan Kas. Saldo serta total masuk dan keluar hanya tampil untuk user dengan izin `Lihat Saldo Kas`. Izin: `Riwayat Kas`.
- **Barang** (`Page=Barang`): jumlah dan nilai yang dibeli serta terjual, stok saat ini, dan harga beli terakhir, terendah, serta tertinggi per satuan utama. Tab Pembelian memuat supplier, tab Penjualan memuat member, dan tab Stok Opname memuat koreksi stok. Izin: `Riwayat Barang`.
- **Kode Batch** (`Page=BarangExpired`): jumlah yang dibeli dan terjual serta sisa batch, dengan tab Pembelian dan Penjualan. Batch yang dihapus lalu dibuat ulang tidak membawa riwayat lamanya. Izin: `Riwayat Kode Batch`.
- **Harga beli:** harga dan nilai pembelian pada riwayat Barang dan Kode Batch hanya tampil untuk user dengan izin `Lihat Harga Pokok`.
- **Export:** satu file Excel dengan judul spesifik, misalnya `Riwayat Transaksi Member Rina`, ringkasan, dan satu sheet untuk setiap tab. Jika datanya lebih dari 5.000 baris, export berupa CSV berisi tab yang sedang dibuka.
- **Hapus data:** form hapus member, supplier, biaya operasional, barang, dan kode batch memperingatkan jumlah transaksi yang riwayatnya tidak dapat dibuka lagi setelah data dihapus. Transaksinya tetap tersimpan. Kas yang sudah dipakai transaksi tidak dapat dihapus.
- **Instalasi lama:** tambahkan kode `Riwayat Member`, `Riwayat Supplier`, `Riwayat Kas`, `Riwayat Biaya Operasional`, `Riwayat Barang`, dan `Riwayat Kode Batch` melalui menu Kode Fitur, lalu berikan kepada entitas dan pengguna yang memerlukannya.

### Ringkasan Dashboard

Dashboard menampilkan ringkasan Barang, Penjualan, Pembelian, dan Operasional dengan animasi angka. Grafik area merangkum penjualan dan pembelian per bulan pada tahun berjalan berdasarkan zona waktu yang tercatat saat user login pada `akses_login.local_timezone_user`. Kartu profil menampilkan tanggal, jam digital 24 jam, dan zona waktu dalam satu panel. Dashboard juga menampilkan identitas serta kontak perusahaan dari pengaturan umum, sepuluh transaksi terbaru untuk tiap kelompok penjualan, pembelian, dan operasional, serta hingga sepuluh barang yang stoknya sudah mencapai batas minimum. Data ringkasan diperbarui otomatis setiap 15 detik dan hanya diberikan kepada pengguna yang sudah login; pembaruan otomatis ini tidak memperpanjang masa berlaku login.

### Notifikasi

Lonceng pada navbar menampilkan titik merah berkedip jika ada hal yang perlu perhatian. Jumlah dihitung saat halaman dibuka, lalu setiap 5 detik selama tab terlihat, tanpa memperpanjang masa berlaku login. Setiap notifikasi hanya menampilkan jumlah dan membuka halaman tujuan yang sudah difilter, misalnya `index.php?Page=Barang&stok=menipis`.

- **Jenis:** barang hampir habis, barang belum ada harga jual, kode batch segera atau sudah kedaluwarsa, transaksi Penjualan, Pembelian, dan Transaksi Operasional yang mendekati atau melewati tempo, sesi stok opname yang belum selesai, kas dan pengaturan umum yang belum ada, serta email gateway dan kredensial Google yang belum aktif.
- **Izin:** lonceng memakai izin `Notifikasi`; setiap jenis hanya tampil jika pengguna juga memiliki izin membuka halaman tujuannya.
- **Filter lewat alamat:** semua daftar yang memakai `FormAjax.tabel` membaca pilihan filter dari alamat halaman. Nilai yang tidak dikenal diabaikan.
- **Syarat bersama:** notifikasi dan filter daftar memakai `SyaratPerhatian()` pada `_Config/GlobalFunction.php`, sehingga jumlahnya selalu sama.
- **Instalasi lama:** tambahkan kode `Notifikasi` melalui menu Kode Fitur, lalu berikan kepada entitas dan pengguna yang memerlukannya.

Title browser menampilkan nama fitur yang sedang dibuka dan nama aplikasi dari Pengaturan Umum, misalnya `Beranda | Monogram Core`. Nama fitur setiap halaman didaftarkan pada `_Partial/JudulHalaman.php`.

Susunan menu samping mengikuti `.agent/Prompt/Menu.md`. Saat halaman dibuka, menu yang aktif ditempatkan di tengah sidebar oleh `assets/js/menu.js`. Menu Logout menampilkan modal konfirmasi yang sama dengan menu profil. Menu samping memakai latar `#134848`, logo pada bagian atas, teks putih, heading segmen `#4FA2A2`, dan penanda menu aktif berwarna `#FFF9F2` dengan teks `#134848`. Navbar memakai latar `#0C2C2C`, tombol toggle bundar di tepi sidebar, pencarian, ikon lonceng notifikasi, dan avatar profil tanpa nama pada baris navbar. Saat sidebar ditutup di desktop, ikon toggle berubah arah dan logo bergeser keluar dari layar.

Tabel di dalam card tampil selebar card pada semua halaman. Susunan HTML yang diperlukan ada pada `.agent/Style/Card.md`.

Form tambah dan edit member memakai susunan field yang konsisten serta dropzone foto bergaris putus-putus biru. File dapat dipilih lewat dialog atau diseret ke area dropzone. Proses edit memvalidasi ID, nama, tanggal, status, format email, keunikan email/kontak, dan tipe MIME serta ukuran foto sebelum menyimpan perubahan. Jika foto baru berhasil disimpan, foto lama yang tidak digunakan member lain akan dihapus.

Pada form tambah member, tanggal masuk diisi otomatis dengan tanggal saat data disimpan dan status awal member ditetapkan sebagai `Aktif`.

Pagination daftar member menonaktifkan tombol Previous pada halaman pertama dan tombol Next pada halaman terakhir. Jika hasil hanya satu halaman, kedua tombol dinonaktifkan.

Ekspor member menghasilkan file XLSX dengan kolom yang mengikuti tabel `anggota`: ID, tanggal masuk, nama, email, kontak, foto, dan status.

Import member menggunakan template XLSX dengan kolom Tanggal Masuk, Nama Member, Email, dan Kontak. Tanggal dari Excel diterima dalam format tanggal native, `DD/MM/YYYY`, `YYYY-MM-DD`, dan format tanggal umum lain; status data baru otomatis `Aktif`, dan baris dengan email atau kontak duplikat dilewati serta dilaporkan.

Izin fitur member menggunakan aturan `Daftar Member`, `Detail Member`, `Tambah Member`, `Edit Member`, `Hapus Member`, `Import Member`, `Export Member`, dan `Riwayat Member`. Izin diperiksa di tampilan serta endpoint backend, dan proses perubahan data memakai token CSRF. Proses tambah, edit, hapus, import, dan export yang berhasil dicatat ke tabel `log` dengan kategori `Member`.

Blok logika PHP dan JavaScript pada fitur anggota memiliki komentar berbahasa Indonesia yang menjelaskan tujuan proses seperti validasi izin, pemuatan data, CRUD, import, dan export.

Halaman daftar member menampilkan notifikasi sukses menggunakan Bootstrap Toast dan memberi efek blur singkat saat isi daftar diperbarui.

---

## Petunjuk Instalasi

Ikuti langkah-langkah berikut secara berurutan untuk mempersiapkan aplikasi hingga siap digunakan:

### Langkah 1: Clone / Salin Kode Proyek
Letakkan direktori proyek pada root web server Anda (contoh pada WAMP: `c:\wamp64\www\MonogramCore`).

### Langkah 2: Instal Dependensi PHP dan Frontend
Buka terminal pada direktori root proyek, lalu jalankan perintah berikut:

```bash
composer install
npm install
```

### Langkah 3: Konfigurasi `.env` dan Inisialisasi Database (CLI)
Aplikasi menyediakan script installer berbasis CLI (`install.php`) yang otomatis memeriksa `.env`, meminta input konfigurasi koneksi berdasarkan `.env.example`, membuat database jika belum ada, serta mengimpor struktur tabel dari `_Database/Schema.sql`.

Jalankan perintah berikut melalui terminal:

```bash
php install.php
```

Ikuti instruksi interaktif pada terminal:
1. Jika `.env` belum ada atau masih berisi nilai default, masukkan nilai untuk:
   - `SERVERNAME` (contoh: `localhost`)
   - `DBUSERNAME` (contoh: `root`)
   - `DBPASSWORD` (kosongkan dan tekan Enter jika tidak menggunakan password)
   - `DBNAME` (contoh: `monogramcore2`)
2. Jika `.env` sudah terisi sebelumnya, Anda dapat memilih untuk langsung menggunakan konfigurasi yang ada (`y`) atau mengisi ulang (`n`).
3. Script membuat `EMAIL_ENCRYPTION_KEY` pada `.env` jika belum ada. Kunci yang sudah ada tidak diganti.
4. Script akan terhubung ke MySQL, membuat database dengan collation `utf8mb4_0900_ai_ci`, dan mengimpor `_Database/Schema.sql`.

> **Catatan**: `_Database/Schema.sql` dirancang untuk dijalankan pada database kosong (tidak menggunakan `DROP TABLE`). Jika database sudah memiliki tabel, pastikan untuk meninjau terlebih dahulu sebelum melanjutkan impor.

### Sinkronisasi Kode Fitur (CLI)
Setelah memperbarui aplikasi yang sudah terpasang, jalankan `code-syn.php` untuk menambahkan kode fitur baru dari `_Database/feature_role.json` ke database. Data yang sudah ada tidak diubah atau dihapus, dan script aman dijalankan berulang.

```bash
php code-syn.php --cek     # melihat data yang akan ditambahkan tanpa menyimpan
php code-syn.php           # menambahkan kode fitur yang belum ada
php code-syn.php --admin   # sekaligus memberikan izin yang belum dimiliki entitas dan seluruh akun Admin
```

Opsi `--admin` memberikan semua izin pada `feature_role.json`, termasuk izin Admin yang pernah dicabut. Izin untuk entitas dan pengguna lain tetap diatur melalui aplikasi. Script hanya dapat dijalankan melalui terminal dan tidak dapat dibuka dari browser.

### Langkah 4: Jalankan Aplikasi
1. Pastikan layanan Web Server (Apache/Nginx) dan MySQL sudah berjalan.
2. Buka browser dan akses halaman login aplikasi, misalnya:
   ```text
   http://localhost/MonogramCore/Login.php
   ```
3. Masuk menggunakan akun yang terdaftar pada tabel `akses`.

---

## Mekanisme Waktu, Zona Waktu, Logging, dan Rate Limit

- **Zona Waktu & Format Waktu**:
  - Waktu yang disimpan di database memakai **UTC** dengan format `Y-m-d H:i:s`. Koneksi di `_Config/Connection.php` juga memakai UTC, sehingga `CURRENT_TIMESTAMP` ikut UTC.
  - Waktu yang ditampilkan mengikuti zona waktu pengguna pada `akses_login.local_timezone_user`, yang dicatat saat login. Jika tidak valid, dipakai `Asia/Jakarta`.
  - Kolom yang hanya berisi tanggal (tipe `DATE`) menyimpan tanggal lokal pengguna dan tidak dikonversi.
  - Fungsi di `_Config/GlobalFunction.php`:
    - `WaktuUtc()`: waktu sekarang untuk disimpan.
    - `WaktuLokal($format)`: waktu sekarang menurut pengguna, misalnya untuk nilai awal form.
    - `UtcKeLokal($waktu, $format, $zona)`: menampilkan waktu dari database.
    - `LokalKeUtc($waktu)`: menyimpan tanggal/jam yang diisi pengguna.
    - `RentangUtc($periode)` dan `SyaratWaktuUtc($kolom, $periode)`: filter per tahun, bulan, atau tanggal lokal.
  - **Status penerapan**: sudah berlaku untuk login, sesi, log aktivitas, reset password, email gateway, akses pengguna, profil, dokumentasi, transaksi, kas, stok opname, dan laporan. Modul Member dan Akun Perkiraan masih memakai `Asia/Jakarta`.
  - Untuk pencatatan log layanan API (`_API`), timestamp menggunakan zona waktu **UTC** dengan format **ISO 8601** (contoh: `2026-12-04T09:15:30.125Z`).
- **Mekanisme Logging**:
  - **Log Aktivitas Aplikasi**: Dicatat ke tabel `log` pada database melalui fungsi `addLog()` di `_Config/GlobalFunction.php` dengan menyimpan `id_akses`, `datetime_log`, `kategori_log`, dan `deskripsi_log`.
  - **Log Layanan API (`_API`)**: Setiap aktivitas pada hari yang sama dicatat dalam satu file JSON harian (contoh: `01-01-2027.json`) yang memuat `timestamp`, `level` (`DEBUG`, `INFO`, `WARNING`, `ERROR`, `CRITICAL`), `event`, `request_id`, `service`, `method`, `endpoint`, `ip`, `status_code`, `duration_ms`, `message`, dan `context` (tanpa menyimpan kredensial sensitif seperti password atau token).
- **Rate Limit**:
  - Pembatasan jumlah *hit* request per satuan waktu diterapkan untuk melindungi endpoint dari penyalahgunaan serta menjaga stabilitas performa server, dengan mengembalikan status HTTP `429 Too Many Requests` apabila batas terlampaui.

## Akses, Level Akses, Fitur, dan Profil

Fitur `Akses`, `AksesEntitas`, `AksesFitur`, dan `MyProfile` memakai fungsi bersama di `_Page/Akses/_FungsiAkses.php` serta pemeriksaan sesi, izin, metode, dan token CSRF di `_Page/Akses/_ValidasiRequest.php`.

- **Izin per tindakan:** tambah, ubah, hapus, dan izin diperiksa pada tampilan dan backend. Mengubah level dan izin akun memerlukan `Ijin Akses Pengguna`. Mengatur fitur bawaan level memerlukan `Default Fitur Entitas Akses`.
- **Level akses:** mengganti level akun akan mengganti seluruh izinnya dengan fitur bawaan level tersebut. Mengubah fitur bawaan level tidak mengubah izin akun yang sudah ada. Mengganti nama level ikut memperbarui akun yang memakainya.
- **Hapus akun:** izin, sesi, dan log akun ikut terhapus. Akun yang sedang dipakai tidak dapat dihapus oleh pemiliknya sendiri.
- **Foto pengguna:** maksimal 2 MB (JPG, PNG, atau GIF), diperiksa dari isi file dan disimpan dengan nama acak.
- **Komponen form umum:** `assets/js/main.js` juga menyediakan format input rupiah, tombol kode acak, baris form berulang, dan Select2 dengan data dari server. Cara pakainya ada di `.agent/Skill/SKILL.md`.
- **Fondasi fitur Barang:** kode barang, nama kategori harga, harga per barang dan kategori, serta nomor batch per barang dijaga unik oleh database. Kolom `barang.konversi` sudah dihapus karena konversi satuan utama selalu 1; modul transaksi lama masih membacanya dan akan disesuaikan saat modul tersebut dibuat ulang.
- **Fondasi stok opname:** satu barang hanya dapat tercatat sekali dalam satu sesi (dijaga unik oleh database), dan status sesi bawaannya Dalam Pengerjaan. Izin `Selesaikan Stok Opname` dan `Export Stok Opname` sudah tersedia.
- **Sesi stok opname:** halaman `StockOpename` menampilkan daftar sesi dan rincian sesi secara bergantian tanpa memuat ulang halaman. Hanya satu sesi yang dapat berjalan. Sesi yang sudah Selesai terkunci, tetapi masih dapat dihapus tanpa mengubah stok barang. Nilai kelebihan dan kekurangan hanya tampil untuk pengguna dengan izin `Lihat Harga Pokok`.
- **Rincian stok opname:** stok barang langsung diganti dengan stok akhir setiap kali hasil hitung disimpan, dan keterangan wajib diisi jika terdapat selisih. Selisih selalu dibandingkan dengan stok sebelum opname, juga saat hitungan diperbaiki. Jika hanya keterangan yang diubah, stok barang tetap. Menghapus rincian tidak mengembalikan stok. Mengisi dan menghapus rincian memakai izin `Edit Stok Opname`.
- **Selesaikan sesi:** tombol centang pada halaman rincian menampilkan jumlah barang yang sudah dan belum dihitung sebelum sesi dikunci. Diperlukan izin `Selesaikan Stok Opname` dan minimal satu barang yang sudah dihitung. Stok barang tidak berubah pada langkah ini, termasuk barang yang belum dihitung.
- **Export rincian stok opname:** file Excel berisi barang yang sudah dihitung. Kolom harga pokok dan jumlah hanya disertakan untuk pengguna dengan izin `Lihat Harga Pokok`.
- **Lembar hitung stok opname:** PDF A4 untuk diisi tangan, tanpa stok sistem. Memakai izin `Export Stok Opname` dan hanya tersedia untuk sesi yang berjalan.
- **Import hasil hitung:** template berisi barang yang belum dihitung pada sesi (maksimal 5.000 baris). Stock Akhir yang kosong dianggap belum dihitung, dan baris bermasalah dilewati beserta alasannya. Aturan perhitungan sama dengan form, tetapi import tidak dapat mendeteksi transaksi yang terjadi setelah barang dihitung, sehingga lakukan sebelum ada transaksi baru. Memakai izin `Edit Stok Opname`.
- **Menghapus barang** ikut menghapus rincian stok opname barang tersebut, sehingga jumlah item serta nilai kelebihan dan kekurangan pada sesi lama ikut berubah.
- **Scan barcode stok opname:** arahkan kursor ke kolom scan pada halaman rincian, lalu pindai label dengan alat scan (yang mengirim Enter) atau ketik kodenya. Kamera tidak didukung.
- **JavaScript umum:** `FormAjax` di `assets/js/main.js` menyediakan `tabel`, `modal`, `form`, `reset`, `select2`, dan `toast` untuk dipakai fitur lain.
