# Bantuan
Merupakan fitur yang dapat diakses oleh pengguna tanpa ijin akses untuk memperoleh informasi bantuan aplikasi, atau mempelajari cara kerja aplikasi yang ditulis oleh developer.

## Cara Akses Halaman Bantuan
Cara masuk ke halaman bantuan dapat dilakukan menggunakan 3 cara.
- Pada bagian dropdown MyProfile di pojok kanan atas, ubah URL menuju `index.php?Page=Help`
- Pada bagian menu kiri "Bantuan"
- Form pencarian bantuan yang ada pada navbar.
  - Ubah form menjadi select2 tanpa icon chevron ke bawah.
  - Pertahankan style pencarian bantuan seperti sekarang.
  - User mengetik pencarian pada form
  - Sistem menampilkan data list select2 hasil pencarian bantuan yang menampilkan judul dan preview deskripsi.
  - Sistem mencari karakter yang sesuai dengan keyword pencarian dari judul, kategori, deskripsi dan isi konten.
  - User memilih hasil pencarian yang muncul.
  - Sistem mengarahkan ke halaman `index.php?Page=Help&id={id dokumentasi}`

## Halaman Utama Bantuan
- Halaman utama berada di `index.php?Page=Help`
- Menampilkan daftar kategori dalam bentuk label.
- Jika di click akan memfilter data sesuai kategori yang dipilih.
- Tandai kategori yang dipilih.
- Hanya bisa memilih 1 kategori (bukan tag filter)
- Daftar kategori disertai jumlah dokumentasi (Cntoh : "Transaksi (2)" artinya kategori Transaksi memiliki 2 data dokumentasi).
- Data dokumentasi dalam bentuk grid card dengan lebar `col-md-4` per dokumentasi dengan ketinggian dibuat sama.
- Setiap card menampilkan judul, datetime creat dan potongan deskripsi.
- Jika card di click akan mengarah ke `index.php?Page=Help&id={id dokumentasi}` atau halaman detail bantuan.
- Pagging

## Halaman Detail bantuan
- Menampilkan tombol kembali di kanan atas sejajar dengan judul halaman.
- Menampilkan card berisi detail bantuan.
- Card Header berisi judul dan kategori di bawahnya.
- Card body berisikan Deskripsi dengan cetak miring khas Caption, dan isi konten (tanpa garis <hr> dibawahnya)
- Card Footer menampilkan author di sisi kiri dan Datetime Creat di sisi kanan.

# Rencana Pengembangan
Status: **selesai**, termasuk Q1.

Hasil akhir:
- Tombol kembali pada halaman detail selalu menuju halaman utama Bantuan (P10).
- Tabel `help` sudah dihapus dari `Schema.sql` dan database lokal. Di server lain, periksa isinya lalu hapus secara manual.
- Diuji dengan data tiruan dan sesi tiruan. Belum diuji dengan login asli.

## 1. Kondisi saat ini
| Bagian | Temuan |
|---|---|
| Halaman `Help` | Masih memakai fitur lama: data dari tabel `help`, editor TinyMCE, dan izin `Dokumentasi Sistem`. Pencariannya rentan SQL injection, dan proses tambahnya tidak memeriksa izin maupun token CSRF. |
| Tabel `help` | Kosong (0 data) pada database lokal. Hanya dipakai oleh `_Page/Help`. |
| Sumber data baru | `_Page/Dokumentasi/IndexDokumentasi.json`. Fungsi membaca JSON, memotong teks, dan menyaring HTML sudah tersedia di `_FungsiDokumentasi.php`. |
| Menu kiri | Sudah menuju `index.php?Page=Help`. |
| Dropdown profil | Masih menuju `index.php?Page=Help&Sub=HelpHome`. |
| Pencarian navbar | Masih input teks biasa yang mengirim `keyword` ke halaman Help. Di layar kecil, form ini muncul lewat ikon pencarian. |

## 2. Keputusan yang diperlukan
| No | Pertanyaan | Saran |
|---|---|---|
| P1 | Siapa yang boleh membuka Bantuan? | Semua pengguna yang sudah login, tanpa izin khusus. Menulis dokumentasi tetap melalui menu Dokumentasi dengan izinnya. |
| P2 | Apakah semua dokumentasi langsung tampil di Bantuan? | Ya. JSON tidak memiliki status draft, sehingga dokumentasi yang isinya belum selesai juga terlihat oleh semua pengguna. |
| P3 | Apakah berkas lama di `_Page/Help` boleh dihapus? | Ya. `Help.php` ditulis ulang dan 8 berkas lainnya dihapus, sehingga celah keamanannya ikut hilang. Pemberitahuan "Simpan Help Berhasil" di `RoutingSwal.php` juga dihapus. |
| P4 | Bagaimana dengan tabel `help`? | Hapus dari `Schema.sql` dan database karena tidak dipakai lagi. Sebelum dihapus, pastikan tabel di server lain juga kosong. |
| P5 | Di mana pengguna mengetik kata kunci? Select2 membuka kolom ketik di dalam dropdown, bukan di kotak yang diklik. | Kolom ketik diletakkan tepat menutupi kotak pencarian, sehingga pengguna tetap merasa mengetik di form yang sama. |
| P6 | Apa fungsi ikon kaca pembesar pada form? | Membuka pencarian, sama seperti mengklik kotaknya. Pengguna tetap memilih salah satu hasil; tidak ada halaman hasil pencarian. |
| P7 | Bagaimana jika kata kunci lebih dari satu kata? | Semua kata harus ditemukan, boleh di bagian yang berbeda. Urutan hasil: cocok di judul, kategori, deskripsi, lalu isi konten. Pencarian dimulai dari 2 karakter. |
| P8 | Bagaimana cara menampilkan semua kategori lagi? | Tambahkan label "Semua (jumlah)" di urutan pertama, terpilih sejak awal. Kategori lain diurutkan sesuai abjad. |
| P9 | Berapa card per halaman dan bagaimana urutannya? | 9 card (3 baris), dari tanggal dibuat yang terbaru. Deskripsi dipotong 120 karakter. |
| P10 | Ke mana tombol kembali mengarah? | Ke daftar dengan kategori dan halaman terakhir yang dibuka. Jika detail dibuka dari pencarian, kembali ke daftar semua kategori. |

### Saran tambahan (opsional)
| No | Saran | Alasan |
|---|---|---|
| Q1 | Berhenti memuat TinyMCE di semua halaman (`FooterJs.php` dan `main.js`), lalu hapus dari `package.json`. | Hanya dipakai oleh halaman Help lama. Setelah P3 disetujui, pustaka ini tidak diperlukan dan hanya memperlambat halaman. |

## 3. Tahapan
### Tahap 1 - Halaman utama dan detail
- Tulis ulang `_Page/Help/Help.php`: label kategori beserta jumlahnya, grid card `col-md-4` dengan tinggi sama, dan paging. Seluruh card dapat diklik.
- Kategori dan nomor halaman disimpan di URL, sehingga tombol Back browser tetap berfungsi dan halaman ini tidak memerlukan JavaScript maupun modal.
- Buat `_Page/Help/_DetailHelp.php` untuk `index.php?Page=Help&id={id}`. Jika ID tidak ditemukan, tampilkan pesan dan tombol kembali.
- Tanggal ditampilkan menurut zona waktu pengguna. HTML isi konten disaring kembali saat ditampilkan, dengan gaya yang sama seperti halaman Dokumentasi.

### Tahap 2 - Pencarian navbar
- Buat `_Page/Help/PilihanBantuan.php` untuk mencari pada judul, kategori, deskripsi, dan isi konten (teksnya saja, bukan tag HTML). Hasil dimuat 10 data setiap kali digulir dan hanya untuk pengguna yang sudah login.
- Ubah `_Partial/DashboardSearch.php` menjadi Select2 tanpa ikon chevron dengan gaya kotak yang sekarang. Setiap hasil menampilkan judul dan potongan deskripsi.
- Skripnya diletakkan di `assets/js/main.js` karena pencarian tampil di semua halaman.

### Tahap 3 - Tautan dan pembersihan
- Ubah tautan dropdown profil menjadi `index.php?Page=Help`.
- Hapus rute JavaScript dan modal Help, lalu hapus berkas lama (P3), tabel `help` (P4), dan TinyMCE (Q1) sesuai keputusan.
- Perbarui `README.md` dan `Mapping.md`.

### Tahap 4 - Evaluasi
- Buka halaman dengan akun tanpa izin `Dokumentasi Sistem`, dan pastikan pengguna yang belum login ditolak.
- Cocokkan jumlah pada label kategori dengan card yang tampil. Uji paging, data kosong, kategori atau ID yang tidak dikenal, serta judul dan deskripsi yang panjang.
- Uji pencarian dari beberapa halaman, di desktop dan ponsel, termasuk kata kunci yang hanya ada di isi konten.
- Pastikan halaman lain tetap berjalan setelah berkas lama dan TinyMCE dihapus.

## 4. Catatan
- Tidak ada izin baru dan tidak ada pustaka baru.
- Bantuan hanya membaca data, sehingga tidak dicatat pada log aktivitas.
- Pencarian membaca seluruh file JSON setiap kali. Ini cukup untuk ratusan dokumentasi; pengindeksan baru diperlukan jika jumlahnya jauh lebih besar.

# Keputusan Atas Pertimbangan
P1 : Ya, setuju
P2 : Ya, setuju
P3 : Ya, setuju
P4 : Ya, setuju
P5 : Ya, setuju
P6 : Ya, setuju
P7 : Ya, setuju
P8 : Ya, setuju
P9 : Ya, setuju
P10 : Tombol kembali muncul di halaman detail bantuan, jadi tombol kembali mengarah ke halaman utama bantuan 

Q1 : Ya, setuju
