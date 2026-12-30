# Setting General
Merupakan fitur untuk mengelola pengaturan umum, hanya berisikan form pengaturan (tanpa tabel).

## Persiapan
Pelajari ulang struktur tabel yang sudah saya ubah `_Database\Schema.sql`.

## Cara Kerja
- Halaman Setting General berisikan form sesuai parameter pada tabel `setting_general`
- User mengisi form Setting General
- Menyimpannya pada database
- Sistem melakukan reload untuk mengetahui perubahan
- Menampilkan Sweet Alert menggunakan session swal `_Partial\RoutingSwal.php`

## Penjelasan Parameter
- `title_page` : Menyimpan informasi nama perusahaan (Butik)
- `kata_kunci` : Menyimpan json list `keyword` untuk metada header HTML.
- `deskripsi` : Gambaran deskripsi perusahaan, untuk disertakan dalam metatag header HTML.
- `alamat_bisnis` : Alamat perusahaan ditulis dalam text bebas
- `email_bisnis` : Alamat email kontak perusahaan (Bukan email gateway)
- `telepon_bisnis` : Nomor Kontak, Telepon/WA perusahaan
- `logo` : Logo rasio 1:1 yang akan ditampilkan pada halaman dashboard. Jika pengaturan belum ada default (`assets\img\Company\Default-Logo.png`)
- `logo_landscape` : Logo perusahaan dalam versi rasio landscape. Ditampilkan pada halaman login, lupa password, reset password dan dashboard. Jika data belum ada default `assets\img\Ui\logo.png`
- `base_url` : Informasi base URL yang digunakan oleh aplikasi. (Ex: http://localhost/)Monograp, https://monograp.com)

## File Logo
- Logo landscape dan logo 1:1, keduanya disimpan di `assets\img\Company`
- Menggunakan nama file unik (generate otoamtis oleh PHP)
- Maksimal 2 mb, dengan format JPG, PNG, GIF, WEBP

## Bagaimana dengan Favicon?
File Favicon tidak ada hubungannya, karena akan menampilkan logo aplikasi secara statis. Favicon akan selalu menggunakan directory `assets\img\Favicon` dan tidak siubah secara dinamis pada antarmuka aplikasi.

## Yang terpengaruh
- Halaman Dashboarad
- Halaman Login
- Halaman Lupa Password
- Halaman Reset Password
- Metatag HTML utama (index.html)
Jika menemukan halaman lain yang terpengaruh langsung sesuaikan saja tanpa meminta ijin.