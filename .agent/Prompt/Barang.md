# Barang
Buatkan 4 Fitur yang saling terikat : Kategori Harga, Master Barang, Kode Batch dan Diskon.

## Persiapan
- pastikan anda sudah memahami aturan project `.agentrules`
- Pelajari struktur database terbaru `_Database\Schema.sql`
- Pelajari aturan ijin akses `_Database\feature_role.json`
- Anda boleh menambahkan aturan ijin akses pada `_Database\feature_role.json` dan `_Database\Schema.sql`
## Saran
- Lakukan bertahap satu-persatu.
- Catat `SKILL.md` dan `README.md` setiap selesai membuat fitur.
- Evaluasi keterkatian antar 4 fitur tersebut agar konsisten.

## Tugas anda
- Buat rencana pengembangannya untuk saya
- Berikan Rekomendasi fitur dalam rencana pengembangan tersebut.
- Rencana pengembangan ditulis pada dokumen ini
- Anda boleh melakukan pembuatan fitur setelah saya setujui.

## Penjelasan Fitur
1. **Kategori Harga**: Berfungsi mengelola data kategori harga jual barang pada tabel `barang_kategori_harga`.
2. **Master barang** : berfungsi mengelola data barang `barang`.
3. **Kode Batch**    : Berfungsi mengelola kode batch masing-masing barang `barang_bacth`
4. **Diskon**        : Berfungsi mengelola periode dan nominal diskon `barang_diskon`

## Aturan Gelobal Untuk 4 Fitur Ini
1. Menggunakan style yang konsisten
2. Karena saling terikat, gunakan script yang reuseable.

## Kategori Harga
### Halaman Utama
- Tombol Filter
- Tombol Tambah kategori harga
- Card tabel kategori harga
- Pagging

### Kolom Yang Ditampilkan
- No
- Kategori Harga
- Keterangan : Tampilkan maksimal 20 karakter
- Opsi : Detail, Edit, Delete

### Autran tambahan
- Validasi nama kategori harga tidak boleh duplikat

## Master Barang
### Halaman Utama
- Tombol Dropdown Export/Import
- Tombol Filter
- Tombol Tambah
- Card Tabel Data
- Pagging

### Kolom Yang Ditampilkan
- No
- Kode
- Nama Barang
- Kategori
- Stok
- Satuan
- Opsi : Detail, Edit, Hapus, Cetak Label, Kode Batch.

### Form Tambah Barang
- Kode Barang : Tersedia tombol generate random string
- Nama Barang : Input text
- Kategori : select2 distinct dari data barang, input kategori baru, 
- Deskripsi : Textarea
- Stok : Input Number, Step 0.01
- Satuan : Select2 Distinct dari data barang, Input satuan baru
- Satuan multi : Multiple form.
- Harga Pokok : Input text, batasi hanya angka, input format Rupiah (00.000)
- Harga Jual :
  - Multi Form sesuai kategori harga
  - Input text, batasi hanya angka, input format Rupiah (00.000)
- Stok Minimum (Beri tahu user apa gunanya informasi ini)
- Foto Barang (Multiple form)
  - Memungkinkan Upload beberapa file foto
  - Masing-masing file disertai caption
  - Validasi filesize maksimal 2mb
  - Validasi filetype : JPG, PNG, WEBP, GIF

### Detail Barang
Menampilkan modal detail barang seperti biasa sesuai data yang diinput :
- Kode Barang
- Nama barang
- Kategori
- Deskripsi
- Stok + Satuan
- Harga Beli
- Harga Jual Multi sesuai kategori harga
- Foto Barang (Jika ada) buat dalam bentuk grid

### Hapus Barang
Menghapus data barang akan menghapus semua data turunannya termasuk file foto.

### Kode Batch
- Menampilkan modal list kode batch barang yang terhubung.
- Limit 10 
- pagging

### Export Maseter Barang
- Export Ke File Excel
- Menampilkan modal Export
- Kolom Excel menampilkan No, Kode, Nama barang, Kategori, Deskripsi, Harga Pokok, Stok, stok minimum, Satuan

### Import
- Menampilkan modal form import
- Redaksi petunjuk cara import
- Sarankan download templae excel
- buatkan template excel
- Kolom dinamis sesuai kategori harga
- Form input file excel dengan dropzone
- Import barang disertai dengan multi harga berdasarkan kategori harga

### Satuan Multi
Setiap item barang dapat disertai dengan satuan multi.
- Konversi multi digunakan untuk menghitung jumlah stok berdasarkan satuan tersebut.
- Contoh kasus 1 :
  - Misalnya stok di data barang 12 satuannya PCS
  - Di multi satuan menyatakan Box dengan konversi 10
  - Artinya berdasarkan satuan multi (Box) stok ada 1,2 Box
- Contoh kasus 2 :
  - Misalnya stok di data barang ada 6 satuannya Bungkus
  - Di multi satuan menyatakan PCS dan konversinya 0,1
  - Artinya berdasarkan satuan multi (PCS) stok ada 60 PCS

## Kode Batch
### Halaman Utama
- Tombol Dropdown Export/Import
- Tombol Filter
- Tombol Tambah
- Card Data Tabel
- Pagging

### Kolom Yang Ditampilkan pada Tabel
- No
- Kode Barang
- Nama Barang
- No Batch
- QTY
- Expire Date
- Reminder Date
- Status

### Tambah
- Select2 pilih data barang, limit 10, infinity scroll
- input text no batch disertai tombol generate batch 
- Form input date expired date
- Form Input date reminder date
- Select option status
- qty_batch menunjukan jumlah item dengan batch yang sama.
- Status

### Detail Kode Batch
- Menampilkan modal detail kode batch
  - Kode Barang
  - Nama Barang
  - Kategori
  - Kode Batch
  - Date Expired
  - Reminder Date
  - QTY
  - Status

---

# Rencana Pengembangan

Status: **disetujui**. Tahap 1, 2, 3 (3a, 3b, 3c), 4, 5, R5 (diskon massal), dan 6 selesai. Yang tersisa hanya R6 (varian ukuran dan warna), direncanakan terpisah.

## 1. Kondisi saat ini
- Semua tabel `barang*` di database masih kosong, jadi struktur dapat diubah tanpa memindahkan data.
- `_Page/Barang` dan `_Page/BarangExpired` sudah ada, tetapi masih memakai pola lama. Di kedua folder ini tidak ada berkas yang memanggil pemeriksaan izin `IjinAksesSaya()`.
- Halaman Kategori Harga dan Diskon belum ada. Tabel `barang_foto` dan `barang_diskon` belum dipakai kode mana pun.
- Kolom `barang.konversi` sudah dihapus dari skema, tetapi masih dibaca oleh fitur Barang, Kode Batch, Penjualan, Pembelian, dan Transaksi Jual Beli. Bagian yang membacanya tidak akan berjalan benar sampai disesuaikan.
- Library barcode (`picqer/php-barcode-generator`), PDF (`mpdf`), Excel (`phpspreadsheet`), dan Select2 sudah terpasang. Tidak perlu dependensi baru.

## 2. Keputusan yang diperlukan
Tabel ini adalah usulan awal. Yang berlaku adalah "Jawaban Atas Keputusan" di akhir dokumen, dengan penerapan berikut:

- **K3:** modul transaksi tidak diubah.
- **K4:** barang selalu bisa dihapus. Rincian stok opname ikut terhapus, sedangkan rincian transaksi tetap ada karena menyimpan salinan nama barang, supaya total transaksi dan jurnal tidak berubah. Konfirmasi hapus menampilkan jumlah data yang terdampak.
- **K5:** kategori harga selalu bisa dihapus. Konfirmasi hapus menampilkan jumlah harga barang yang ikut terhapus.

| No | Hal | Rekomendasi |
| --- | --- | --- |
| K1 | `barang_satuan.konversi_multi` bertipe `int`, sehingga konversi 0,1 (contoh kasus 2) tersimpan sebagai 0. | Ubah menjadi `decimal(15,4) NOT NULL`. **Wajib**, karena tanpa ini contoh kasus 2 tidak bisa dihitung. |
| K2 | Kode barang, nama kategori harga, dan pasangan barang + kategori harga belum dijaga unik oleh database. | Tambahkan `UNIQUE` pada `barang.kode_barang`, `barang_kategori_harga.kategori_harga`, `barang_harga (id_barang, id_barang_kategori_harga)`, dan `barang_bacth (id_barang, no_batch)`. |
| K3 | Modul transaksi masih membaca `barang.konversi` (sekitar 26 berkas). | Perbaikan kecil: konversi satuan utama dianggap 1. Alur transaksi lainnya tidak diubah. |
| K4 | Menghapus barang ikut menghapus rincian stok opname karena relasi `CASCADE`. | Tolak penghapusan jika barang sudah dipakai di transaksi atau stok opname. Barang yang belum pernah dipakai dihapus beserta semua turunannya dan file foto. |
| K5 | Menghapus kategori harga ikut menghapus semua harga jual pada kategori itu. | Tolak penghapusan jika kategori masih dipakai, dan tampilkan jumlah barang pemakainya. |
| K6 | Stok dapat diubah dari form Edit Barang tanpa jejak. | Stok hanya diisi saat tambah atau import. Setelah itu stok berubah lewat transaksi dan stok opname. |
| K7 | Penjelasan menyebut "nominal diskon", sedangkan kolom `diskon` berisi persen (0-100). | Tetap persen. Form menampilkan harga setelah diskon sebagai bantuan. |
| K8 | `expired_date` dan `reminder_date` wajib diisi. | Tetap wajib. Kode batch hanya dibuat untuk barang yang memiliki kedaluwarsa. |
| K9 | Dibutuhkan folder baru. | Buat `_Page/KategoriHarga` dan `_Page/Diskon`. Kode Batch tetap di `_Page/BarangExpired` karena tautan menunya sudah `Page=BarangExpired`. |
| K10 | Berkas lama di `_Page/Barang` dan `_Page/BarangExpired` akan tergantikan. | Daftar berkas yang tidak dipakai lagi diajukan dulu di akhir tahap terkait, lalu dihapus setelah disetujui. |

## 3. Keterkaitan antar fitur

```
Kategori Harga --< barang_harga >-- Master Barang --< barang_satuan
                                         |---------< barang_foto
                                         |---------< barang_bacth   (Kode Batch)
                                         `---------< barang_diskon  (Diskon)
```

- Kategori harga dibuat paling awal karena menentukan input harga pada form tambah/edit barang dan kolom template import.
- Harga jual disimpan per satuan utama. Harga satuan multi = harga x konversi.
- Stok satuan multi = stok / konversi. Contoh: 12 / 10 = 1,2 Box dan 6 / 0,1 = 60 PCS.
- `stok_barang` adalah acuan stok. `qty_batch` hanya rincian, sehingga menambah batch tidak menambah stok. Jika total batch berstatus Terdaftar melebihi stok, pengguna diberi peringatan.
- Harga setelah diskon = harga jual - (harga jual x diskon / 100).

## 4. Script yang dipakai bersama
- Tetap memakai `_ValidasiRequest.php`, `_FungsiAkses.php`, dan `FormAjax` seperti Kas dan Supplier.
- `_Page/Barang/_FungsiBarang.php` (baru): format dan validasi Rupiah, hitung stok satuan multi, ambil harga per kategori, dan hitung harga setelah diskon.
- `_Page/Barang/PilihanBarang.php` (baru): sumber Select2 barang dengan limit 10 dan infinite scroll, dipakai Kode Batch dan Diskon.
- `assets/js/main.js`: tambah format input Rupiah, tombol kode acak, baris form dinamis (satuan dan foto), dan Select2 AJAX agar dapat dipakai fitur lain.

## 5. Tahapan
Setiap tahap diuji, dicatat pada `SKILL.md`, `Mapping.md`, dan `README.md`, lalu dilaporkan sebelum lanjut ke tahap berikutnya.

### Tahap 1 - Fondasi
- Tambahkan atribut unik (K2) di `Schema.sql` dan database.
- Tambah izin baru di `feature_role.json` dan database, lalu berikan ke Admin.
- Buat script bersama (bagian 4).
- Tambahkan `assets/img/Barang` ke `.gitignore`, dengan pengecualian gambar default jika ada.

### Tahap 2 - Kategori Harga
- Filter, tambah, tabel, pagination, detail, edit, dan hapus.
- Keterangan pada tabel dipotong 20 karakter. Teks lengkap ada di detail.
- Nama tidak boleh duplikat, tanpa membedakan huruf besar dan kecil.

### Tahap 3 - Master Barang
Dibagi menjadi tiga bagian karena cakupannya paling besar.

- **3a. Data utama:** tabel, filter, tambah, detail, edit, dan hapus, termasuk kategori dan satuan dengan Select2, satuan multi, serta harga per kategori. Data barang, satuan, dan harga disimpan dalam satu transaksi database.
- **3b. Foto, label, dan batch:** beberapa foto dengan caption (maksimal 50 karakter sesuai kolom), grid foto di detail, cetak label barcode, dan modal daftar kode batch (limit 10 dengan pagination).
- **3c. Export dan import:** export Excel sesuai kolom yang diminta. Template import dibuat saat diunduh agar kolom harganya mengikuti kategori harga terbaru. Kode yang sudah terdaftar dilewati dan alasannya ditampilkan.

Aturan file foto: JPG, PNG, WEBP, atau GIF, maksimal 2 MB per file. Isi file diperiksa, bukan hanya ekstensinya, dan nama file dibuat acak.

### Tahap 4 - Kode Batch
- Tabel, filter, tambah, detail, edit, hapus, export, dan import.
- Pilih barang dengan Select2 (limit 10, infinite scroll) dan tombol generate nomor batch.
- Reminder date tidak boleh melewati expired date.
- Tanggal diberi penanda warna: sudah kedaluwarsa atau sudah masuk masa pengingat.

### Tahap 5 - Diskon
Rincian Diskon belum ada pada penjelasan di atas. Usulannya:

- **Halaman utama:** tombol filter, tombol tambah, tabel, dan pagination.
- **Kolom tabel:** No, Kode Barang, Nama Barang, Diskon (%), Berlaku Untuk (Semua/Member), Mulai, Berakhir, Status, Opsi (Detail, Edit, Hapus).
- **Status** dihitung otomatis dari periode: Akan Datang, Berlangsung, atau Berakhir.
- **Form:** pilih barang, persen diskon (1-100), khusus member atau semua, serta waktu mulai dan berakhir.
- **Detail:** harga normal dan harga setelah diskon untuk setiap kategori harga.
- **Validasi:** waktu berakhir harus setelah waktu mulai. Periode untuk barang dan sasaran yang sama tidak boleh bertumpuk.
- **Waktu:** disimpan dalam UTC dan ditampilkan sesuai zona waktu pengguna.
- Penerapan diskon otomatis di Penjualan **tidak termasuk**, menunggu rencana modul transaksi.

### Tahap 6 - Evaluasi keterkaitan
- Uji alur lengkap: kategori harga, barang, batch, diskon, lalu hapus barang.
- Uji izin per tombol dan endpoint, serta tampilan desktop dan ponsel.

## 6. Izin akses baru
| Kelompok | Izin yang ditambahkan |
| --- | --- |
| Kategori Harga | Daftar, Detail, Tambah, Edit, Hapus |
| Master Barang | Cetak Label Barang |
| Kode Batch | Detail, Import, Export |
| Diskon | Daftar, Detail, Tambah, Edit, Hapus |

Jumlahnya 14 izin. Izin Barang dan Kode Batch yang sudah ada tetap dipakai.

## 7. Rekomendasi fitur tambahan
R1 sampai R5 sudah disetujui dan masuk ke tahapan pada kolom Saran. R6 direncanakan terpisah.

| No | Fitur | Manfaat | Saran |
| --- | --- | --- | --- |
| R1 | Penanda dan filter stok menipis | Membuat isian Stok Minimum langsung berguna. | Masukkan ke tahap 3a |
| R2 | Izin khusus "Lihat Harga Pokok" | Kasir tidak melihat harga modal di detail dan export. | Masukkan ke tahap 3a |
| R3 | Pilih foto utama | Foto pertama dipakai sebagai gambar kecil di daftar barang. | Masukkan ke tahap 3b |
| R4 | Cetak label untuk banyak barang sekaligus | Mempercepat pelabelan barang baru. | Masukkan ke tahap 3b |
| R5 | Diskon untuk banyak barang atau satu kategori | Satu promo tidak perlu diisi per barang. | Setelah tahap 5 |
| R6 | Varian ukuran dan warna | Penting untuk butik, tetapi memerlukan tabel baru dan memengaruhi stok serta transaksi. | Rencanakan terpisah, sebelum modul transaksi dibuat ulang |

# Jawaban Atas Keputusan
K1 : Sudah saya ubah jadi desimal pada struktur database baru.
K2 : Bantu saya mengubah struktur tabel (Menambahkan atribut unik).
K3 : Untuk transaksi (Penjualan, pembelian) abaikan karena masih menggunakan pola lama dan akan kita perbaiki.
K4 : Data barang harus tetap bisa dihapus, dengan kensekuenasi saat transaksi atau stok opename data ikut terhapus, atau kita buat pola lainnya. 
K5 : Kategori harga harus tetap bisa dihapus dengan konsekueansi bahwa data multi harga barang akan ikut terhapus juga.
K6 : Ya, setuju. Jadi pada form edit tidak ada input ubah stok.
K7 : Ya, maksud saya persen. jadi ketika nanti transaksi sistem menghitung jumlah potongan berdasarkan persen. Namun jangan dulu membuat/mengubah fitur transaksi.
K8 : Ya, Setuju
K9 : Ya, setuju (saya mengijinkan anda membuat folder tersebut)
K10 : Jika ada file script yang tidak berkaitan atau tidak relevan sebaiknya langsung hapus saja untuk memperingan pembacaan pemetaan directory anda.

# Jawaban Atas Keputusan
R1 : Ya, Setuju
R2 : Ya, Setuju
R3 : Ya, Setuju
R4 : Ya, Setuju
R5 : Ya, Setuju
R6 : Ya, Nanti kita pertimbangkan dan rencanakan.

# Keputusan Menghapus Data Excel Lama
Ya, hapus saja