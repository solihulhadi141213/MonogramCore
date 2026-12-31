# Perbaikan MyProfile
Merupakan halaman/fitur yang menampilkan profile pengguna.
Pada halaman ini user dapat melihat informasi akses, ijin akses, mengubah informasi akses, password, foto profile dan melihat ijin akses.

## Perbaikan Card "Informasi Pengguna"
- Tambahkan jumlah total log aktivitas di bawah informasi tanggal diperbaharui.
- Tambahkan card footer
- Pindahkan tombol ubah identitas, foto dan password ke card footer
- Ubah tombol menjadi btn-floating btn-secondary

## Perbaikan  "Izin Akses"
 - Tambahkan card footer
 - Tambahkan jumlah ijin akses di dalam card footer dengan text ukuran kecil abu-abu

## Tambahan card
- Tambahkan card untuk menampilkan grafik aktivitas user dengan ukuran col-md-8  
- Tambahkan card col-md-4 berukuran untuk menampilkan list group nama-nama bulan berisikan jumlah aktivitasnya.

## Card Grafik Aktivitas user
- Terdapat tombol periode, untuk mengubah periode data dari tahunan ke bulanan pada card header sebelah kanan atas.
- Jika diubah ke bulanan maka grafik akan menampilkan aktivitas harian dari tanggl 1-30/31 sesuai jumlah hari.
- Terdapat informasi periode data di judul grafik
- Terdapat jumlah log di card footer

## Card List Group Nama bulan atau tanggal
- Pada mode periode tahunan, list group menampilkan nama bulan
- Pada mode periode bulanan, list group menampilkan tanggal dd/mm/YYYY dengan jumlah aktivitas di periode itu.
- Terdapat informasi periode data di card headernya
- Terdapat jumlah log di card footer
- Ketika bulan atau tanggal di click akan menampilkan modal dengan ukuran modal-xl berisikan tabel aktivitas.
- Terdapat tombol export pada modal tersebut
- Data ditampilkan dengan infinity scroll limit 10
- export data ke excel atau csv seperti pada LogAktivitas

# Rencana Pengembangan
Status: **selesai**, termasuk Q1 dan Q2.

Hasil akhir:
- Database dan izin tidak diubah, dan tidak ada file yang dihapus.
- Password baru terdiri dari 6-64 karakter berupa huruf, angka, atau simbol tanpa spasi. Password yang sudah ada tetap berlaku.
- Belum diuji melalui Apache/WAMP.

## 1. Kondisi saat ini
| Bagian | Temuan |
|---|---|
| Halaman profil | Sudah berfungsi: ubah identitas, foto, dan password, serta daftar izin. Perubahan hanya berlaku untuk akun yang sedang login. |
| Tombol ubah | Masih berupa list group di dalam `card-body`. |
| Card Izin Akses | Tingginya mengikuti card Informasi Pengguna, sehingga tetap sejajar setelah kedua card diberi footer. |
| Log aktivitas | Grafik, daftar, tabel, dan export sudah ada pada fitur Log Aktivitas, tetapi hanya dapat dibuka dengan izin `Log Aktivitas`. |
| Ubah password | Tidak meminta password lama. Siapa pun yang memegang perangkat dalam keadaan login dapat mengganti password akun tersebut. |

## 2. Keputusan yang diperlukan
| No | Pertanyaan | Saran |
|---|---|---|
| P1 | Apakah user tanpa izin `Log Aktivitas` boleh melihat aktivitasnya sendiri? | Ya. Data selalu dibatasi pada akun yang sedang login. ID user diambil dari sesi, bukan dari request, sehingga log user lain tidak dapat dibuka. |
| P2 | Apakah kode Log Aktivitas dipakai ulang? | Ya. Query, tabel, dan export dipindahkan ke berkas pendukung yang dipakai kedua halaman, sehingga hitungan dan format filenya selalu sama. |
| P3 | Apa isi "jumlah total log" pada Informasi Pengguna? | Seluruh log milik user sejak awal, tidak mengikuti periode grafik. Ditampilkan sebagai baris "Total Aktivitas". |
| P4 | Bagaimana bentuk tombol pada card footer? | Tiga tombol ikon `btn-secondary btn-floating` rata kanan: pensil (identitas), gambar (foto), dan kunci (password), dengan keterangan saat disorot. |
| P5 | Apa isi footer Izin Akses? | Jumlah izin yang dimiliki dari seluruh fitur, misalnya "85 dari 120 izin akses". |
| P6 | Bagaimana bentuk tombol periode? | Sama dengan Log Aktivitas: `btn-primary`, ikon kalender, dan tulisan "Periode". Pilihannya ada di dalam modal. Default: Tahunan, tahun sekarang. |
| P7 | Tahun apa saja yang dapat dipilih? | Dari log pertama milik user tersebut sampai tahun sekarang. |
| P8 | Apakah bulan atau tanggal tanpa aktivitas ditampilkan? | Ya, dengan jumlah 0, sama seperti Log Aktivitas. |
| P9 | Apakah kolom User perlu ada pada tabel dan file export? | Tidak, karena isinya selalu nama yang sama. Kolomnya: No, Tanggal/Jam, Kategori, dan Deskripsi. |
| P10 | Bagaimana tinggi card daftar? | Sama dengan card grafik di sebelahnya, dan isinya digulir. Di ponsel, card tersusun ke bawah. |

### Saran tambahan (opsional)
| No | Saran | Alasan |
|---|---|---|
| Q1 | Minta password lama saat mengubah password. | Mencegah akun diambil alih melalui perangkat yang ditinggal dalam keadaan login. Hanya berlaku pada Profil Saya; ubah password oleh admin pada Akun Akses tetap sama. |
| Q2 | Izinkan simbol pada password dan perpanjang batasnya. | Saat ini hanya huruf dan angka, 6-20 karakter. Perubahan ini juga menyentuh Akun Akses dan Reset Password, sehingga lebih baik dikerjakan terpisah. |

## 3. Tahapan
### Tahap 1 - Card informasi dan izin
- Total aktivitas, card footer, dan pemindahan tombol (P3-P5).
- Jika disetujui: password lama pada form ubah password (Q1).

### Tahap 2 - Grafik, daftar, tabel, dan export
- Pisahkan kode bersama dari Log Aktivitas (P2), lalu pakai pada Profil Saya dengan data milik sendiri (P1).
- Card grafik `col-md-8` dan card daftar `col-md-4`, keduanya dengan informasi periode dan jumlah log pada footer.
- Modal `modal-xl` dengan gulir 10 baris dan export Excel atau CSV.

### Tahap 3 - Evaluasi
- Pastikan log user lain tidak dapat dibuka melalui tabel maupun export.
- Cocokkan jumlah grafik, daftar, tabel, dan file export. Uji batas bulan menurut zona waktu user, desktop, dan ponsel.
- Uji ulang Log Aktivitas karena kodenya ikut dipisahkan.

## 4. Catatan
- Database dan izin tidak berubah, dan tidak ada file yang dihapus.
- Seperti pada Log Aktivitas, export tidak dicatat sebagai log. File Excel dipakai sampai 5.000 baris, selebihnya CSV.

# Keputusan Atas Pertimbangan
P1 : Ya, setuju
P2 : Ya, setuju
P3 : Ya, setuju
P4 : Ya, setuju
P5 : Ya, setuju
P6 : Ya, Setuju
P7 : Ya, setuju
P8 : Ya, setuju
P9 : Ya, setuju
P10 : Ya, setuju

Saya setuju Q1-Q2