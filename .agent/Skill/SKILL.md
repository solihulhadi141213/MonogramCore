---
name: membuat-dan-mengubah-fitur
description: Pedoman umum untuk membuat dan mengubah fitur MonogramCore.
---

# Membuat dan Mengubah Fitur

Gunakan panduan ini untuk perubahan di seluruh modul MonogramCore. Aturan yang wajib dan batas kewenangan tetap mengikuti `.agentrules`; peta aktual direktori ada di `.agent/Skill/Mapping.md`.

## Referensi Kerja

| Referensi | Kegunaan |
|---|---|
| `.agentrules` | Aturan proyek, keamanan, izin, dokumentasi, dan batas perubahan. |
| `.agent/Skill/Mapping.md` | Lokasi berkas dan fungsi modul yang tersedia saat ini. |
| `.agent/Style/_Style.md` dan dokumen komponen di `.agent/Style` | Pola antarmuka yang sudah digunakan. |
| `_Partial/RoutingPage.php` | Pemetaan parameter `Page` ke halaman utama. |
| `_Partial/RoutingJs.php` | Pemetaan halaman ke JavaScript. |
| `_Partial/Modal.php` | Pemetaan halaman ke file modal. |
| `_Database/feature_role.json` | Daftar kategori dan kode izin yang tersedia. |
| `_Database/Schema.sql` | Struktur tabel dan relasi basis data. |
| Modul terdekat yang sudah aktif | Contoh alur yang paling sesuai dengan fungsi yang sedang dikerjakan. |

## Definisi Member

Member (`anggota`) adalah pelanggan tetap yang dapat memperoleh diskon sesuai kebijakan pemilik usaha, bukan pengguna aplikasi. Jangan membuat login, password, sesi, atau halaman profil untuk member; akses aplikasi hanya untuk akun pada tabel `akses`.

## Alur Sebelum Mengubah Kode

1. Baca instruksi `.agentrules` dan bagian peta yang berkaitan dengan fitur.
2. Telusuri alur dari halaman/routing ke modal atau form, JavaScript, endpoint, tabel, dan tabel basis data yang terlibat.
3. Pastikan file yang akan dirujuk benar-benar ada dan cari pemanggilnya sebelum mengubah perilaku atau menghapus kode.
4. Pilih modul pembanding berdasarkan kesamaan fungsi. Jangan menganggap semua fitur memakai susunan file atau alur yang sama.
5. Sampaikan rencana singkat dan file/tabel yang akan disentuh. Minta persetujuan hanya untuk hal yang memang memerlukan izin menurut `.agentrules`, seperti perubahan skema atau dependensi.
6. Jika menemukan kode lama yang tampak tidak relevan, laporkan dan tunggu konfirmasi sebelum menghapus file, fungsi, proses, atau fitur.

## Membuat Fitur

1. Tentukan tujuan, pengguna, data yang dibaca/diubah, hasil yang harus terlihat, serta kondisi gagal.
2. Periksa apakah kode fitur, kategori izin, tabel, route, atau komponen yang dibutuhkan sudah tersedia. Jangan menambah struktur database atau dependensi tanpa persetujuan.
3. Buat atau ubah hanya lapisan yang diperlukan. Modul dapat berisi halaman, modal, form AJAX, tabel, JavaScript, proses backend, laporan, atau file template; tidak semua modul memerlukan semua lapisan.
4. Daftarkan route halaman, JavaScript, modal, dan menu hanya bila fitur memang membutuhkan dan belum tersedia.
5. Gunakan komponen UI yang telah didokumentasikan. Jangan membuat efek, gaya, atau pola baru yang belum disetujui.
6. Tambahkan komentar Bahasa Indonesia pada setiap blok kode yang menjelaskan tujuan proses.

## Mengubah Fitur yang Ada

1. Baca file target dan semua file yang memanggil atau memakai alur terkait.
2. Pertahankan perilaku lain yang tidak diminta. Perbaiki masalah tambahan hanya jika diperlukan agar tujuan perubahan berfungsi; selain itu laporkan.
3. Pertahankan pola nama, pesan pengguna, struktur respons, dan mekanisme validasi modul tersebut jika masih sesuai aturan proyek.
4. Perbarui `.agent/Skill/Mapping.md` bila lokasi atau fungsi file dalam `_Page` berubah.
5. Perbarui dokumentasi fitur di `README.md` sesuai ketentuan `.agentrules`.

## Pola Backend

Untuk setiap endpoint backend yang menerima request:

1. Muat helper, koneksi, dan sesi yang diperlukan.
2. Periksa sesi aktif, izin tindakan, dan token CSRF untuk request yang mengubah data.
3. Validasi semua input, tipe, panjang, rentang, dan relasi sebelum mengakses atau mengubah data.
4. Gunakan prepared statement. Escape nilai dinamis saat menghasilkan HTML; jangan menampilkan detail error SQL kepada pengguna.
5. Gunakan transaksi MySQLi untuk satu proses yang harus berhasil atau gagal sebagai satu kesatuan, terutama jika mengubah beberapa tabel.
6. Catat proses yang berhasil dengan `addLog()` sesuai kategori dan deskripsi tindakan.
7. Kirim response dengan format yang diharapkan pemanggil dan pesan pengguna berbahasa Indonesia.

Untuk proses baca, tetap validasi sesi dan izin. Jangan meminta token CSRF untuk request baca kecuali alur atau aturan keamanan endpoint mengharuskannya.

## Pola Fitur Data Master

Contoh penerapan ada di `_Page/Kas` (paling ringkas) dan `_Page/Supplier` (dengan import).

1. Setiap endpoint mengisi `$KodeIzin`, lalu `$WajibCsrf` untuk perubahan data dan export atau `$KolomTabel` untuk baris tabel, kemudian memuat `../Akses/_ValidasiRequest.php`. Berkas tersebut juga memuat fungsi bersama dari `_FungsiAkses.php`.
2. Tabel memakai `DataTabel()` dan `TombolOpsi()`; detail dan konfirmasi hapus memakai `BarisDetail()`; JavaScript memakai `FormAjax`.
3. Field, validasi input, dan ringkasan yang dipakai lebih dari satu file diletakkan pada berkas berawalan `_` (`_Field*`, `_Input*`, `_Ringkasan*`).
4. Nomor kontak atau rekening pada daftar disensor dengan `SensorNomor()` di server, sehingga nomor lengkap tidak pernah dikirim ke browser. Jika nomor bersifat rahasia, jangan jadikan kolom pencarian atau urutan karena digitnya dapat ditebak.
5. Pilihan yang berasal dari data yang sudah ada tetapi boleh ditambah memakai `<select class="select2-form" data-tags="true">` dengan isi dari `OpsiDariKolom()`. Muat form tambah lewat AJAX agar pilihannya selalu terbaru.
6. Fitur baru didaftarkan pada `Menu.php`, `RoutingPage.php`, `RoutingJs.php`, `Modal.php`, dan `_Database/feature_role.json`, lalu izinnya disinkronkan ke database.
7. Jika sebuah kolom dijaga `UNIQUE` oleh database, tangani juga kode error 1062 pada proses simpan karena dua pengguna dapat menyimpan nilai yang sama bersamaan. Contoh: `_Page/KategoriHarga`.
8. Jika penghapusan ikut menghapus data turunan, tampilkan jumlah data yang terdampak pada konfirmasi hapus.
9. `DataTabel()` menerima `$kondisi` (syarat SQL tetap dari kode program, misalnya filter stok menipis) dan `$kolomUrut` (kolom yang boleh diurutkan tetapi tidak dicari). Jangan memasukkan input pengguna ke `$kondisi`. Contoh: `_Page/Barang/TabelBarang.php`.

## Komponen Form Bersama

Skripnya ada di `assets/js/main.js` dan berlaku juga untuk form yang dimuat lewat AJAX. Jangan menulis ulang di file fitur.

1. **Input rupiah:** beri class `input-rupiah` dan `inputmode="numeric"`. Nilai terkirim berformat `25.000`; baca di server dengan `BacaRupiah()` dari `_Page/Barang/_FungsiBarang.php`, yang mengembalikan `null` jika formatnya salah.
2. **Tombol kode acak:** `<button type="button" class="tombol-kode-acak" data-target="#kode" data-awalan="BRG-" data-panjang="8">`. Keunikan tetap diperiksa di server.
3. **Baris form berulang:** bungkus dengan `.baris-berulang` (`data-maksimal`), berisi `.baris-berulang__daftar`, satu `<template>` dengan elemen `.baris-berulang__item`, dan tombol `.tambah-baris`. Teks `__NOMOR__` pada template diganti nomor unik. Tombol hapus memakai class `.hapus-baris`.
4. **Select2 dari server:** tambahkan `data-url` pada `select.select2-form`. Endpoint menerima `q` dan `page`, lalu mengembalikan JSON `results` dan `pagination.more`. Contoh: `_Page/Barang/PilihanBarang.php`.
5. **Upload foto:** periksa setiap file dengan `PeriksaFileFoto()` dari `_Page/Akses/_FungsiAkses.php` (maksimal 2 MB, format ditentukan dari isi file). Untuk beberapa file, periksa semuanya lebih dulu, baru pindahkan, dan hapus file yang sudah dipindahkan jika penyimpanan database gagal. Contoh: `_Page/Barang`.
6. **Tampilan foto:** gunakan class `foto-barang` untuk grid dan `foto-barang-kecil` untuk gambar kecil pada tabel.

## Pola Zona Waktu

- Simpan waktu ke database dalam UTC dengan `WaktuUtc()`; jangan memakai `date()` atau `date_default_timezone_set()` pada kode baru.
- Tampilkan waktu dari database dengan `UtcKeLokal()`, dan isi nilai awal form tanggal dengan `WaktuLokal()`.
- Ubah tanggal/jam dari form dengan `LokalKeUtc()` sebelum disimpan ke kolom `DATETIME`. Kolom `DATE` menyimpan tanggal lokal tanpa konversi.
- Filter tanggal, bulan, atau tahun memakai `RentangUtc()`/`SyaratWaktuUtc()`; jangan memakai `LIKE` pada kolom waktu.
- `addLog()` selalu mencatat waktu UTC sendiri dan mengabaikan parameter `$datetime_log`.
- Modul transaksi, pembayaran, utang/piutang, jurnal, dan laporan belum dimigrasi. Migrasikan penulisan, tampilan, dan filter satu modul sekaligus agar WIB dan UTC tidak tercampur.

## Pola Email Gateway dan Data Rahasia

Contoh penerapan ada di `_Page/SettingService`.

1. Kirim email hanya melalui `SendEmail()` dengan parameter dari `_Config/SettingEmail.php`. File tersebut memuat satu profil dengan `status = 1`. Hasil `"Success"` berarti layanan melaporkan email terkirim; selain itu berisi pesan aman untuk pengguna.
2. Rahasia yang perlu dibaca kembali (misalnya password email) dienkripsi dengan AES-256-GCM. Kuncinya `EMAIL_ENCRYPTION_KEY` pada `.env`, dibuat otomatis oleh `install.php` dan tidak boleh diganti. Password akun pengguna tetap memakai hash, bukan enkripsi.
3. Jangan menampilkan rahasia pada form. Ambil lewat endpoint terpisah dengan izin khusus, token CSRF, dan log. Pada form edit, isian kosong berarti nilai lama dipertahankan.
4. Pengguna tanpa izin mengelola rahasia juga tidak boleh mengubah alamat server tujuan, karena rahasia dapat dialihkan ke server lain.
5. Jika hanya satu data boleh aktif, nonaktifkan data lain dan simpan data baru dalam satu transaksi.
6. Jika banyak endpoint memiliki pemeriksaan yang sama, letakkan pada berkas pendukung berawalan `_` di modul tersebut dan tolak akses langsung.
7. Izin baru ditambahkan pada `_Database/feature_role.json`, lalu disinkronkan dengan menjalankan `php code-syn.php --admin`.

## Pola Data JSON dan Editor Quill

Contoh penerapan ada di `_Page/Dokumentasi`.

1. Baca file dengan `LOCK_SH`. Untuk perubahan, kunci dengan `LOCK_EX` sejak dibaca sampai selesai ditulis, dan periksa duplikat di dalam penguncian tersebut. Jika JSON rusak, hentikan proses; jangan menimpanya.
2. Tutup akses langsung ke file JSON dengan `.htaccess`.
3. HTML dari editor wajib disaring di server dengan `BersihkanHtml()`. Batasi juga `formats` pada Quill agar format yang tidak diizinkan tidak dapat ditempel.
4. Ambil isi Quill dengan `getSemanticHTML()` lalu ganti `&nbsp;` menjadi spasi.
5. Untuk memasang editor pada modal AJAX, gunakan opsi `selesai` pada `FormAjax.modal()`.

## Form, Upload, Import, dan Export

- Gunakan form dan elemen yang sesuai dengan data serta ikuti dokumen komponen di `.agent/Style`.
- Kirim token CSRF bersama request perubahan; saat form dikirim dengan `FormData`, pastikan token ikut berada di dalam form.
- Validasi upload berdasarkan kebutuhan fitur: error unggah, ukuran, ekstensi, MIME, dan nama simpan yang aman.
- Pada edit file, pertahankan file lama jika tidak ada file pengganti. Hapus file lama hanya setelah perubahan berhasil dan pastikan tidak sedang digunakan di tempat lain.
- Validasi berkas import sebelum membaca isinya; cocokkan header/template, validasi setiap baris, cegah duplikasi, dan laporkan data yang dilewati.
- Untuk import dan export Excel, pakai `_Page/Barang/_FungsiExcel.php`: `BukaFileImport()`, `NilaiSel()`, `TeksSel()`, `RupiahSel()`, `DesimalSel()`, `TanggalSel()`, `TampilHasilImport()`, `SusunExcel()`, dan `KirimExcel()`. Jika kolom template bergantung pada data, buat template saat diunduh seperti `ProsesTemplateBarang.php`.
- Jika data tersimpan tetapi perlu peringatan, kirim pesannya sebagai argumen kedua `PesanBerhasil()`. Pesan itu diterima fungsi `berhasil(peringatan)` pada `FormAjax.form`.
- Untuk dua tabel dalam satu halaman, isi `elemen` pada `FormAjax.tabel()` dengan selector filter, pagination, dan modal milik tabel kedua. Tambahkan `tunda: true` jika tabel itu baru dimuat setelah pengguna membukanya.
- Untuk tabel yang perlu mencari kolom dari tabel lain, isi parameter `$tabel` pada `DataTabel()` dengan subquery, seperti `SUMBER_BATCH` pada `_Page/BarangExpired/_FungsiKodeBatch.php`.
- Untuk data berperiode, ikuti `_Page/Diskon/_FungsiDiskon.php`: waktu dibaca sebagai waktu lokal lalu disimpan dalam UTC, dan baris induk dikunci (`FOR UPDATE`) saat memeriksa periode yang bertumpuk.
- Export hanya atribut yang tersedia dan diizinkan. Escape atau tulis data sebagai teks agar konten pengguna tidak diperlakukan sebagai formula spreadsheet.

## Tampilan dan JavaScript

- Ikuti `.agent/Style/_Style.md` serta panduan Button, Card, Modal, Alert, dan komponen lain yang terdaftar.
- Tampilkan aksi hanya jika izin pengguna mengizinkannya; perlindungan endpoint backend tetap wajib.
- Form filter menyesuaikan jenis input dengan kolom yang dicari dan mengatur fokus ke input kata kunci.
- Gunakan JavaScript eksternal pada file modul yang dirutekan. Hindari menyisipkan script inline ke dalam HTML/PHP.
- Untuk konten AJAX, pertahankan target DOM dan tampilkan status proses dengan pola yang digunakan modul tersebut.
- Jaga aksesibilitas dasar: label terkait input, tombol dengan tipe yang tepat, status aria untuk notifikasi, dan fokus keyboard yang terlihat.

## Bahasa dan Gaya Kode

- Dokumentasi, komentar, dan pesan antarmuka menggunakan Bahasa Indonesia kecuali istilah teknis yang lazim.
- Tulis PHP secara prosedural dengan alur atas ke bawah dan blok proses yang jelas.
- Gunakan versi PHP serta pustaka yang sudah tersedia pada proyek.
- Gunakan helper yang ada di `_Config/GlobalFunction.php` sebelum membuat utilitas baru.
- Rapikan indentasi dan komentar; komentar menjelaskan tujuan blok, bukan mengulang setiap baris kode.

## Verifikasi dan Dokumentasi

- Jalankan `php -l` untuk setiap file PHP yang dibuat atau diubah, sebagaimana diwajibkan `.agentrules`.
- Jalankan `git diff --check` untuk memeriksa whitespace.
- Jangan menambah atau menjalankan test baru kecuali pengguna memintanya; lakukan pemeriksaan lain yang diwajibkan instruksi proyek.
- Perbarui `README.md` pada setiap perubahan sesuai ketentuan `.agentrules`.
- Periksa `.gitignore` jika perubahan berkaitan dengan konfigurasi sensitif, log, atau unggahan.
- Akhiri dengan ringkasan perubahan, file utama, dan hasil verifikasi.
