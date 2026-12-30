---
name: membuat-dan-mengubah-fitur
description: Panduan langkah kerja untuk membuat fitur baru atau mengubah fitur yang sudah ada di MonogramCore. Gunakan skill ini setiap kali diminta menambah, mengubah, atau memperbaiki halaman, form, tabel data, modal, atau proses backend.
---

# Membuat dan Mengubah Fitur
Skill ini menjelaskan **cara kerja**. Aturan dan larangan tetap mengacu pada `.agentrules`.

## Referensi
| File | Dibaca untuk |
|---|---|
| `.agentrules` | Aturan, larangan, dan keamanan |
| `.agent/Skill/Mapping.md` | Memahami struktur direktori project |
| `.agent/Style/_Style.md` | Membuat tampilan antarmuka |
| `_Page/Akses` | Contoh gaya penulisan script |
| `_Database/Schema.sql` | Struktur tabel dan relasi |

## Persiapan
Lakukan sebelum membuat maupun mengubah fitur:
1. Pahami seluruh instruksi. Jika ada yang tidak jelas, tanyakan kepada developer sebelum menulis kode.
2. Baca file pada tabel Referensi yang berkaitan dengan pekerjaan.
3. Sampaikan rencana singkat: file yang akan dibuat atau diubah, dan tabel yang digunakan.
4. Minta izin jika pekerjaan membutuhkan folder baru, perubahan `Schema.sql`, atau dependensi baru.

## Membuat Fitur Baru
1. Buat halaman fitur di `_Page` dengan meniru susunan file `_Page/Akses`.
2. Daftarkan izin fitur pada `_Database/feature_role.json`.
3. Daftarkan halaman pada `_Partial/RoutingPage.php`.
4. Daftarkan file JavaScript pada `_Partial/RoutingJs.php`.
5. Daftarkan modal pada `_Partial/Modal.php`, jika fitur memakai modal.
6. Tambahkan menu pada `_Partial/Menu.php`, jika fitur perlu tampil di sidebar.
7. Tulis proses backend dengan urutan: periksa sesi, periksa izin akses, periksa token CSRF, validasi input, jalankan query, catat log dengan `addLog()`, lalu kirim response.
8. Lanjutkan ke bagian Pemeriksaan Akhir.

## Mengubah Fitur
1. Baca seluruh file fitur yang akan diubah dan pahami alurnya.
2. Cari bagian lain yang memakai file, fungsi, atau tabel yang sama.
3. Ubah hanya bagian yang diminta. Pertahankan gaya penulisan dan perilaku yang sudah ada.
4. Jika menemukan masalah lain di luar permintaan, laporkan kepada developer dan jangan langsung diubah.
5. Uji fitur yang diubah beserta fitur lain yang terpengaruh.
6. Lanjutkan ke bagian Pemeriksaan Akhir.

## Aturan Tampilan
- Gunakan komponen yang tertulis pada `.agent/Style/_Style.md`.
- Jika komponen belum tertulis di sana, usulkan desainnya dan minta persetujuan sebelum diterapkan.

## Pemeriksaan Akhir
- [ ] Setiap file PHP yang dibuat atau diubah lolos `php -l <nama_file>`.
- [ ] Izin akses diperiksa di tampilan dan di proses backend.
- [ ] Proses tercatat pada tabel `log`.
- [ ] `README.md` sudah diperbarui.
- [ ] Ringkasan perubahan dan daftar file sudah disampaikan kepada developer.