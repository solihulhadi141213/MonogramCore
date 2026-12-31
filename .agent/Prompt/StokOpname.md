# Stock Opename
Merupakan fitur untuk melakukan perubahan stok barang dengan mencatat proses aktivitas perubahan stok melalui pemeriksaan menghitung barang yang tersedia saat itu. Fitur ini berkaitan dengan tabel `stok_opename` dan `stok_opename_barang`.

## Cara Kerja
1. User membuat sesi stock Opename
2. User Click Detail kemudian lihat selengkapnya
3. Sistem menampilkan rincian stock opename
4. User mencari dan memilih item barang pada rincian
5. User mengisi stock opename dengan opsi edit
6. User mengisi stock awal, stock akhir dan keterangan jika terdapat selisih
7. User menyimpan data rincian stock opename barang tersebut, sistem memperbaharui tampilan tabel.
8. Pada saat menyimpan, sistem menghiutng selisih, menyimpan harga pokok saat itu dan menghitung jumlahnya.
9. Selisih stock dan jumlah selisih mungkin bernilai negatif yang artinya bahwa terdapat kerugian karena kehilangan barang.

## Halaman Utama
Halaman utama stock Opename terdiri dari 2 bagian yang ditampilkan secara bergiliran (terpisah)
Kedua halaman tidak akan tampil secara bersamaan.
Gunakan javascript agar ketika ditampilkan, halaman tidak reload.

1. Halaman data sesi stock Opename
  - Tombol Filter
  - Tombol Tambah Sesi
  - Card Data Tabel Sesi Stock Opename

2. Halaman rincian sesi stock opename
  - Tombol Kembali (btn-floating) berisi icon
  - Card Detail Sesi Stock Opename
  - Tombol Export
  - Tombol Filter
  - Card Data tabel Rincian stock opnemae

## Sesi Stock Opename
Berfungsi menambah data sesi stock opename

### Kolom Yang Ditampilkan
- Tanggal : Dapat di click dan menampilkan modal detail
- Jumlah Item
- Kelebihan
- Kekurangan
- Status
- Opsi : Detail, Edit, Hapus

### Tambah Sesi Stok Opename
- Tanggal : Terisi Default hari ini
- Status : Default Dalam Pengerjaan

### Detail Sesi Stok Opename
Pada saat click detail, sistem menampilkan modal detail stock opename dan terdapat tombol lihat selengkapnya.
Tombol rincian selengkapnya akan mengarah ke halaman rincian stock opename.

### Edit Sesi Stock Opename
Modal form edit sama dengan form tambah.

### Hapus 
Menghapus data sesi stock opename akan menghapus semua riwayat stock opename tanpa mengubah stok aktual barang.

## Rincian Stock Opename
Berfungsi mengelola stock opename per item barang.
Pada halaman ini menampilkan detail informasi sesi stock opename.

### Kolom Yang Ditampilkan
- Kode : Kode Barang
- Barang : Nama Barang
- Harga (pokok) 
- Stock Awal 
- Stock Akhir
- Selisih : Stock awal - stock akhir
- Jumlah (Rp) : Harga Posksk * Selisih
- Opsi : Detail, Edit dan Hapus

### Penjelasan Opsi
- Detail : Menampilkan informasi rincian stok opename
- Edit : Jika data yang dipilih belum memiliki record pada tabel `stok_opename_barang` maka sistem insert data, sebaliknya berarti sistem update data.
- Hapus : Berarti menghapus dari ricord `stok_opename_barang`

---

# Rencana Pengembangan

Status: **disetujui**. Semua tahap (1 sampai 6) selesai. Jurnal (F4) masih dipertimbangkan.

## 1. Kondisi saat ini
- Folder `_Page/StockOpename` (16 berkas) sudah ada, tetapi masih memakai pola lama: izin hanya diperiksa di halaman utama, prosesnya tidak memeriksa izin maupun CSRF, dan nilai filter langsung masuk ke query (rawan SQL injection).
- Modul lama langsung mengubah stok setiap kali rincian disimpan, dan ikut mengubah harga pokok di master barang.
- Tabel `stok_opename` dan `stok_opename_barang` sudah sesuai kebutuhan, termasuk kolom `keterangan` yang baru ditambahkan. Di database baru ada 1 sesi dan belum ada rincian, jadi struktur aman diubah.
- Izin Daftar, Detail, Tambah, Edit, dan Hapus Stok Opname sudah tersedia. Izin export belum ada.
- Menu dan routing `Page=StockOpename` sudah ada dan tetap dipakai.

## 2. Keputusan yang diperlukan
Tabel ini adalah usulan awal. Yang berlaku adalah "Jawaban Atas Keputusan" di akhir dokumen, dengan perbedaan berikut:

- **S2 dan S3:** stok barang langsung diganti dengan stok akhir setiap kali rincian disimpan, baik data baru maupun perubahan. Menyelesaikan sesi hanya mengunci data.
- **F4:** jurnal otomatis tidak dibuat karena masih dalam pertimbangan.

| No | Hal | Rekomendasi |
| --- | --- | --- |
| S1 | Rumus "Stock awal - stock akhir" menghasilkan nilai positif saat barang hilang. Ini berlawanan dengan poin 9 pada Cara Kerja, yaitu nilai negatif berarti kerugian. | Selisih = stok akhir - stok awal. Jumlah = harga pokok x selisih. Contoh: 10 menjadi 8 = -2, negatif berarti kerugian. |
| S2 | Kapan stok barang berubah? Dokumen belum menyebutkannya. | Saat sesi diubah menjadi Selesai, bukan setiap kali rincian disimpan. Salah input masih bisa diperbaiki sebelum stok berubah. |
| S3 | Bagaimana stok diubah saat sesi selesai? | Stok sekarang ditambah selisih, bukan diganti stok akhir. Penjualan yang terjadi setelah barang dihitung tidak hilang. Jika hasilnya kurang dari nol, sesi tidak bisa diselesaikan dan barang yang perlu dihitung ulang ditampilkan. |
| S4 | Apakah sesi yang sudah Selesai boleh diubah? | Tidak. Sesi dan rinciannya terkunci dan statusnya tidak bisa dikembalikan. Koreksi dilakukan dengan sesi baru. Sesi tetap bisa dihapus tanpa mengubah stok, sesuai dokumen. |
| S5 | Dokumen meminta pengguna mengisi stok awal. | Terisi otomatis dari stok sistem dan tidak bisa diubah, supaya selisih tidak bisa dimanipulasi. Pengguna hanya mengisi stok akhir dan keterangan. |
| S6 | Dua sesi berjalan bersamaan dapat menghitung barang yang sama, sehingga stok terkoreksi dua kali. | Hanya boleh ada satu sesi Dalam Pengerjaan. Tanggal yang sama boleh dipakai lebih dari sekali. |
| S7 | Apakah keterangan wajib jika ada selisih? | Wajib. Jika tidak ada selisih, boleh kosong. |
| S8 | Barang yang belum dihitung saat sesi diselesaikan. | Stoknya tidak berubah. Jumlah barang yang belum dihitung ditampilkan pada konfirmasi. |
| S9 | Kolom Harga dan Jumlah (Rp) memperlihatkan harga pokok. | Hanya tampil untuk pengguna dengan izin `Lihat Harga Pokok`, sama seperti Master Barang. Berlaku juga untuk kolom Kelebihan dan Kekurangan serta file export. |
| S10 | Izin baru. | Tambah `Export Stok Opname` dan `Selesaikan Stok Opname`. Izin kedua dipisah karena mengubah stok. Mengisi dan menghapus rincian memakai izin `Edit Stok Opname`. |
| S11 | Perubahan struktur database. | `UNIQUE (id_stok_opename, id_barang)` agar satu barang tidak tercatat dua kali dalam satu sesi, dan `status` menjadi `NOT NULL DEFAULT 0`. |
| S12 | Berkas lama di `_Page/StockOpename`. | Dihapus dan diganti, sesuai keputusan K10 pada `Barang.md`. |

## 3. Alur kerja

```
Tambah sesi (Dalam Pengerjaan)
   -> Detail -> Lihat Selengkapnya
   -> cari barang -> Edit -> isi stok akhir dan keterangan -> Simpan
      (stok awal, harga pokok, selisih, dan jumlah dihitung sistem; stok barang = stok akhir)
   -> ulangi untuk barang lain
Selesaikan sesi -> konfirmasi -> sesi terkunci
```

Aturan perhitungan:

- Stok awal dan harga pokok diambil dari data barang saat rincian dibuat, sehingga riwayat tidak berubah ketika harga pokok berubah.
- Jika stok akhir diubah, stok awal = stok barang sekarang - selisih lama, yaitu stok sistem seandainya barang itu belum diopname. Contoh: 10 dihitung 8, lalu diperbaiki menjadi 9, maka selisihnya menjadi -1, bukan +1. Transaksi yang terjadi di antaranya tetap diperhitungkan. Harga pokok diambil ulang.
- Jika hanya keterangan yang diubah, stok awal, harga pokok, dan stok barang tidak berubah.
- Menghapus rincian hanya menghapus catatannya. Stok barang tidak dikembalikan, sama seperti menghapus sesi.
- Kelebihan = total Jumlah yang positif. Kekurangan = total Jumlah yang negatif.
- Harga pokok di master barang tidak diubah oleh stok opname.
- Rincian dan stok barang disimpan dalam satu transaksi database, sehingga keduanya selalu berubah bersama.

## 4. Keterkaitan dengan fitur lain
- **Master Barang:** stok opname menjadi jalur koreksi stok, karena form edit barang tidak bisa mengubah stok (K6).
- **Hapus barang (K4):** rincian opname barang itu ikut terhapus, sehingga Jumlah Item, Kelebihan, dan Kekurangan pada sesi lama ikut berubah.
- **Kode Batch:** qty batch tidak ikut berubah. Peringatan pada Kode Batch muncul jika total batch melebihi stok baru.
- **Transaksi:** tidak diubah (K3).
- **Jurnal:** kerugian atau kelebihan tidak dijurnal otomatis (F4).

## 5. Tahapan
Setiap tahap diuji, dicatat pada `SKILL.md`, `Mapping.md`, dan `README.md`, lalu dilaporkan sebelum lanjut.

### Tahap 1 - Fondasi
- Terapkan S11 pada `Schema.sql` dan database.
- Tambah dua izin baru pada `feature_role.json` dan database, lalu berikan ke Admin.
- Kembangkan `FormAjax.tabel` agar satu halaman dapat memuat dua tabel dengan filter dan pagination masing-masing. Halaman yang sudah ada tidak berubah.

### Tahap 2 - Sesi Stok Opname
- Tabel (Tanggal, Jumlah Item, Kelebihan, Kekurangan, Status, Opsi), filter, tambah, detail, edit, dan hapus.
- Tanggal terisi hari ini menurut zona waktu pengguna. Status awal Dalam Pengerjaan.
- Tombol Lihat Selengkapnya pada modal detail membuka halaman rincian tanpa memuat ulang halaman.
- Berkas lama diganti pada tahap ini.

### Tahap 3 - Rincian Stok Opname
- Tombol kembali, card detail sesi, filter, dan tabel semua barang sesuai kolom pada dokumen.
- Filter: semua, belum dihitung, sudah dihitung, dan ada selisih. Sesi yang sudah Selesai awalnya hanya menampilkan barang yang sudah dihitung.
- Opsi Detail, Edit (insert atau update), dan Hapus. Selisih langsung terlihat saat stok akhir diketik.
- Stok barang langsung diganti dengan stok akhir saat rincian disimpan.
- Scan barcode (F1): kode yang cocok langsung membuka form rincian barang tersebut.

### Tahap 4 - Selesaikan Sesi
- Konfirmasi menampilkan jumlah barang yang dihitung, yang belum dihitung, serta total kelebihan dan kekurangan.
- Sesi dikunci dan dicatat pada log. Stok tidak berubah lagi pada langkah ini.
- Status Selesai pada form edit sesi memakai proses yang sama.

### Tahap 5 - Export, lembar hitung, dan import
- Export Excel rincian satu sesi, termasuk keterangan.
- Cetak lembar hitung dalam bentuk PDF (F2).
- Import hasil hitung dari Excel (F3), dengan aturan perhitungan dan validasi yang sama seperti form.

### Tahap 6 - Evaluasi
- Uji alur lengkap, termasuk stok yang berubah saat sesi berjalan, dua pengguna menyelesaikan sesi bersamaan, hapus barang, izin, serta tampilan desktop dan ponsel.

## 6. Rekomendasi fitur tambahan

| No | Fitur | Manfaat | Saran |
| --- | --- | --- | --- |
| F1 | Pencarian cepat dengan scan barcode | Scan label, lalu form rincian barang langsung terbuka. | Masukkan ke tahap 3 |
| F2 | Cetak lembar hitung (PDF) | Daftar barang dengan kolom kosong untuk dihitung di rak. | Masukkan ke tahap 5 |
| F3 | Import hasil hitung dari Excel | Mempercepat opname untuk barang yang banyak. | Masukkan ke tahap 5 |
| F4 | Jurnal otomatis atas selisih | Kerugian stok langsung masuk laporan keuangan. | Tidak dibuat, masih dipertimbangkan |

# Jawaban Atas Keputusan S1-S12
S1 : Ya, Setuju
S2 : Stok Berubah ketika mengimpan rincian baik ketika kondisi update atau insert.
S3 : Stok Barang diambil dari stok akhir yang diinput user.
S4 : Ya setuju, sesi stock opnemae yang sudah dilakukan tidak bisa diubah.
S5 : Ya, saya keliru. Stok awal seharusnya menggunakan data dari stok pada barang.
S6 : Ya, setuju. Ketika membuat sesi stok opename baru, cek apakah terdapat sesi stock opename yang sedang berjalan.
S7 : Ya, setuju
S8 : Ya, setuju
S9 : Ya, Setuju
S10 : Ya, setuju. Sesuaikan ijin akses pada `_Database\feature_role.json` serta pada database
S11 : Ya, setuju. Perbaharui pada `_Database\Schema.sql` dan database `monogram`
S12 : Ya, setuju

# Jawaban Atas Keputusan F1-F4
F1 : Ya, setuju
F2 : Ya, Setuju
F3 : Ya, Setuju
F4 : Tidak, jurnal itu masih dalam pertimbangan
