# Log Aktivitas
Merupakan fitur untuk menampilkan laporan audit aktivitas user pada sistem yang dicatat pada tabel `log`.

## Instrukti
- Pelajari desain tampilan pada `.agent\Design\log-aktivitas.png`
- Pelajari struktur tabel `log` dan relasinya dengan tabel `akses`

## Parameter
- Periode Data (Select Option) : Tahunan, Bulanan (Default Tahunan)
- Jika tahunan, muncul form lanjutan untuk memilih tahun data (Default Tahun sekarang)
- Jika memilih bulanan akan muncul form lanjutan, pilih tahun dan pilih bulan.
- Secara default, sistem akan memilih tahunan dengan periode tahun sekarang.


## Halaman Utama
- Card tampilan grafik aktivitas berdasarkan periode (Default Tahunan, Tahun sekarang)
- Card tampilan list group aktivitas berdasarkan bulan di tahun periode (Default Periode tahun Sekarang)
- Card tampilan list group aktivitas berdasarkan user (Default Periode tahun Sekarang)
- Card tampilan list group aktivitas berdasarkan kategori aktivitas (Default Periode tahun Sekarang)

## Card Grafik Aktivitas
- Setiap perubahan periode, grafik akan berubah sesuai periode.
- Jika periode tahunan maka sumbu X akan berisi nama-nama bulan (Jan-Des)
- Jika periode bulanan maka sumbu x akan berubah menjadi tanggal (1-30/31)

## Card tampilan list group aktivitas berdasarkan bulan
- Card list menampilkan nama bulan
- terdapat jumlah user masing-masing bulan (Jumlah DISTINCT `id_akses`)
- Terdapat jumlah aktivitas log pada bulan tersebut
- Apabila di click akan menampilkan modal yang berisikan tabel log di periode tersebut :
  - No, 
  - Tanggal/Jam, 
  - User, 
  - Kategori, 
  - Deskripsi
- Data tabel ditampilkan menggunakan infinity scroll dengan limit 10.
- Terdapat tombol export pada modal tersebut, yang berfungsi export ke excel.

## Card tampilan list group aktivitas berdasarkan user
- Card list group menampilkan daftar nama user, email dan jumlah aktivitas
- Apabila di click maka akan menampilkan modal berisikan tabel data aktivitas user pada periode tersebut
- Header tabel :
  - No, 
  - Tanggal/Jam, 
  - User, 
  - Kategori, 
  - Deskripsi
- Data tabel ditampilkan menggunakan infinity scroll dengan limit 10.
- Terdapat tombol export pada modal tersebut, yang berfungsi export ke excel.

## Card tampilan list group aktivitas berdasarkan kategori aktivitas
- Card list group menampilkan daftar kategori aktivitas, jumlah aktivitas berdasarkan distinct deskripsi yang sama dan jumlah aktivitas kategori tersebut.
- Apabila di click akan menampilkan modal tabel aktivitas kategori tersebut pada periode tersebut.
- Header tabel :
  - No, 
  - Tanggal/Jam, 
  - User, 
  - Kategori, 
  - Deskripsi
- Data tabel ditampilkan menggunakan infinity scroll dengan limit 10.
- Terdapat tombol export pada modal tersebut, yang berfungsi export ke excel.

# Rencana Pengembangan
Status: **selesai**. Jawaban akhir ada pada bagian Jawaban Atas Pertimbangan dan didahulukan jika berbeda dengan saran di bawah ini.

Hasil akhir:
- Struktur database tidak diubah, dan 16 file lama dihapus.
- Export berupa Excel sampai 5.000 baris, selebihnya CSV tanpa batas jumlah.
- Login dan logout kini dicatat. Reset password sudah dicatat sebelumnya.
- Belum diuji melalui Apache/WAMP.

## 1. Kondisi saat ini
| Bagian | Temuan |
|---|---|
| Halaman lama | Terdiri dari 19 file dengan tiga mode terpisah (Dataset, Rekapitulasi, Grafik). Tampilannya tidak sesuai desain baru, sehingga lebih tepat dibuat ulang. |
| Log API dan Email | `TabelAktivitasApis.php` dan `TabelAktivitasEmail.php` membaca tabel `log_api` dan `log_email` yang tidak ada di database. |
| Keamanan | `DataValue.php` dapat dibuka tanpa login dan memasukkan nama kolom dari request langsung ke query (celah SQL injection). `FormKeywordAktivitasUmum.php` menampilkan kategori dan nama user tanpa memeriksa izin. |
| Grafik | Hasilnya ditulis ke `GrafikAktivitas.json` yang dipakai bersama. Dua user yang membuka grafik bersamaan dapat saling menimpa, dan filenya selalu muncul sebagai perubahan di Git. |
| Export | File lama berupa tabel HTML, bukan Excel. |
| Tabel `log` | Struktur dan indeksnya sudah cukup. Waktu tersimpan dalam UTC, sehingga periode dihitung dari zona waktu user. |
| Hapus akun | Relasi `log` ke `akses` memakai `ON DELETE CASCADE`. Jika akun dihapus, seluruh jejak auditnya ikut hilang. |
| Yang belum dicatat | Login, logout, dan reset password. |

## 2. Keputusan yang diperlukan
### Tampilan
| No | Pertanyaan | Saran |
|---|---|---|
| A1 | Di mana pilihan periode ditempatkan? Desain belum menampilkannya. | Di kanan judul card grafik: Periode, Tahun, dan Bulan (hanya muncul pada mode Bulanan). Seluruh card langsung berubah saat pilihan diganti. |
| A2 | Tahun apa saja yang dapat dipilih? | Dari tahun log pertama sampai tahun sekarang. |
| A3 | Pada mode Bulanan, apa isi card "By Periode"? | Tetap daftar bulan pada tahun terpilih, dan bulan yang dipilih diberi tanda. Card grafik, user, dan kategori mengikuti bulan tersebut. |
| A4 | Apakah bulan tanpa aktivitas ditampilkan? | Ya, Januari sampai Desember dengan angka 0, kecuali bulan yang belum terjadi. |
| A5 | Apakah user tanpa aktivitas ditampilkan? | Ya, dengan angka 0 di urutan bawah. Pada desain, Dewi Widiastuti tampil tanpa jumlah. |
| A6 | Bagaimana urutan daftarnya? | Bulan menurut kalender; user dan kategori dari jumlah terbanyak. Daftar panjang dapat digulir di dalam card. |

### Modal dan export
| No | Pertanyaan | Saran |
|---|---|---|
| A7 | Bagaimana urutan tabel pada modal? | Terbaru di atas, 10 baris setiap kali digulir. Data berikutnya diambil setelah baris terakhir yang tampil, sehingga log baru tidak menyebabkan baris ganda. |
| A8 | Izin apa yang dipakai untuk export? | Izin `Log Aktivitas` yang sudah ada, karena isinya sama dengan yang tampil di layar. Tidak perlu izin baru. |
| A9 | Apa isi file Excel? | Seluruh data modal tersebut (bukan hanya 10 baris), dengan kolom yang sama. Dibatasi 20.000 baris; jika lebih, user diminta memilih periode bulanan. |
| A10 | Apakah export dicatat sebagai log? | Ya, kategori `Log Aktivitas`, sama seperti export lainnya. |

### Database dan file lama
| No | Pertanyaan | Saran |
|---|---|---|
| A11 | Apakah log tetap disimpan saat akun dihapus? | Ya. Tambah kolom `nama_akses` pada `log`, ubah `id_akses` menjadi boleh NULL, dan ubah relasinya menjadi `ON DELETE SET NULL`. Jejak audit tetap ada dengan nama user terakhir. Perlu mengubah `Schema.sql` dan database `monogram`. |
| A12 | Apakah file lama dihapus? | Ya, 16 file yang tidak dipakai lagi, termasuk halaman API, Email, dan `GrafikAktivitas.json`. `Aktivitas.php`, `Aktivitas.js`, dan `ModalAktivitas.php` ditulis ulang. |

### Saran tambahan (opsional)
| No | Saran | Alasan |
|---|---|---|
| H1 | Catat login, logout, dan reset password. | Bagian penting dari audit, tetapi saat ini tidak ada jejaknya. |
| H2 | Tambahkan kode atau nama data pada deskripsi, misalnya "Hapus Penjualan PJ-20270101-ABCDE". | Saat ini log hanya berbunyi "Hapus Penjualan", sehingga tidak diketahui data yang mana. Konsekuensinya, hitungan "jumlah aktivitas berdasarkan deskripsi yang sama" menjadi tidak berguna, kecuali kodenya disimpan pada kolom terpisah `referensi_log`. Kolom terpisah lebih disarankan. |
| H3 | Hapus log lama secara otomatis. | Belum disarankan. Jumlah log masih sedikit dan audit sebaiknya disimpan lengkap. |

## 3. Tahapan
### Tahap 1 - Fondasi
- Jika A11 disetujui: cadangkan database, ubah tabel `log`, isi `nama_akses` untuk log yang sudah ada, lalu sesuaikan `Schema.sql` dan `addLog()`.
- Jika H1 disetujui: catat login, logout, dan reset password.

### Tahap 2 - Halaman utama
- Pilihan periode, card grafik (area, ApexCharts yang sudah terpasang), serta card bulan, user, dan kategori sesuai desain.
- Satu endpoint JSON memuat data keempat card, sehingga angkanya selalu dari periode yang sama. Tidak ada lagi file JSON yang ditulis di server.
- Hapus file lama (A12).

### Tahap 3 - Modal dan export
- Satu modal dan satu endpoint tabel dipakai oleh ketiga card, dengan infinite scroll 10 baris.
- Export Excel memakai fungsi yang sudah ada pada `_Page/Barang/_FungsiExcel.php`.

### Tahap 4 - Evaluasi
- Cocokkan jumlah grafik, card, modal, dan Excel. Uji batas bulan dan tahun menurut zona waktu user, data banyak, izin, desktop, dan ponsel.
- H2 dikerjakan setelah tahap ini jika disetujui, karena menyentuh hampir semua fitur.

## 4. Catatan
- Jumlah user per bulan dihitung dari `id_akses` yang berbeda. Akun yang sudah dihapus tidak ikut terhitung sebagai user, tetapi aktivitasnya tetap dihitung dan tampil sebagai "nama (akun dihapus)".
- Karena default-nya tahun sekarang, halaman pada awal tahun hanya berisi sedikit data. Log tahun lalu dilihat dengan mengganti tahunnya.


# Jawaban Atas Pertimbangan
A1 : Tombol di tampilkan di atas kanan sejajar judul fitur di luar card.
A2 : Ya, saya setuju
A3 : Isi card berisikan tanggal 1 sampai tanggal 30/31 sesuai jumlah hari
A4 : Ya tampilkan dengan jumlah 0 termasuk bulan yang belum terjadi
A5 : Ya tampilkan paling bawah. User diurutkan berdasarkan jumlah aktivitas terbanyak
A6 : Ya, setuju
A7 : Ya, setuju
A8 : Ya, setuju
A9 : Tampilkan semua data log tanpa batasan, gunakan file CSV jika terlalu berat. Optimalisasikan query saat export.
A10 : Tidak perlu dicatat.
A11 : Tidak, log akan terhapus jika akses user dihapus.
A12 : Ya, Hapus semua file yang tidak relevan.
H1 : Ya catat aktivitas penting, periksa apakah sudah ada script untuk mencatat lognya.
H2 : Tidak perlu, tidak perlu ubah proses pencatatan log pada fitur yang sudah jadi. Kita lakukan pada instrukti terpisah.
H3 : Log lama akan di hapus pada proses maintenance dengan mekanisme khusus di masa depan. Jadi tidak perlu dulu. 