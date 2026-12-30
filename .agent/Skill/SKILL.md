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

## Form, Upload, Import, dan Export

- Gunakan form dan elemen yang sesuai dengan data serta ikuti dokumen komponen di `.agent/Style`.
- Kirim token CSRF bersama request perubahan; saat form dikirim dengan `FormData`, pastikan token ikut berada di dalam form.
- Validasi upload berdasarkan kebutuhan fitur: error unggah, ukuran, ekstensi, MIME, dan nama simpan yang aman.
- Pada edit file, pertahankan file lama jika tidak ada file pengganti. Hapus file lama hanya setelah perubahan berhasil dan pastikan tidak sedang digunakan di tempat lain.
- Validasi berkas import sebelum membaca isinya; cocokkan header/template, validasi setiap baris, cegah duplikasi, dan laporkan data yang dilewati.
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
