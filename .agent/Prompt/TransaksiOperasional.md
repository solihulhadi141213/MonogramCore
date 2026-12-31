# Transaksi Operasional
Merupakan fitur untuk mencatat transaksi biaya operasional seperti gaji pegawai, listrik, air, biaya sewa dll.

## Persiapan
- Pelajari struktur tabel pada database
- Sesuaikan tabel schema dengan database terbaru

## Ketentuan
- Fitur ini menggunakan url : `index.php?Page=TransaksiOperasional`
- Sesuaikan URL pada menu

## Halaman Utama
- Menampilkan tombol export
- Menampilkan tombol filter
- menampilkan tombol tambah
- Menampilkan card data tabel
- Pagging

## Aturan Penting
- Transaksi tidak boleh menghasilkan status "Piutang"
- Asumsinya adalah tidak ada transaksi pada fitur ini yang diretur
- Retur Gaji, pengembalian biaya bayar listrik air dll dapat dilakukan dengan mngubah transaksi ini.

## Cara Kerja
1. User click tambah transaksi.
2. Sistem menampilkan modal tambah transaksi dengan ukuran yang cukup besar (modal-xl)
3. User memilih kategori transaksi biaya operasional sesuai `biaya_operasional` (select option)
3. User memilih jenis transaksi biaya operasional sesuai `biaya_operasional` (select option)
4. User mengisi Tanggal dan Jam Transaksi
5. User memilih Supplier/Vendor sesuai tabel supplier (select2)
6. Sistem menampilkan tabel rincian dan tombol tambah rincian.
7. User click tambah rincian
8. Sistem menampilkan sub modal form tambah rincian.
9. User mengisi form select2 keterangan rincian yang menampilkan data secara `distinct` dari kolom `rincian` tabel `transaksi_rincian_operasional` namun user dapat mengisi manual jika tidak ditemukan.
10. User mengisi harga dan qty
11. Sistem menampilkan nominal subtotal
12. User dapat mengisi diskon (diskon nominal)
13. Sistem menampilkan total (memperbaharui jumlah total)
14. User click tambahkan.
15. Sistem memperbaharui tabel rincian.
16. User dapat mengubah atau menghapus tabel rincian tersebut.
17. Tabel rincian terdiri dari : No, Rincian, Harga, QTY, Diskon, Total dan opsi
18. User mengisi metode pembayaran sesuai enum `metode` pada tabel `transaksi_pembayaran`
19. User mengisi jumlah nominal uang yang dibayar
20. Jika lebih akan menampilkan kembalian.
21. Jika kurang akan dianggap Utang.
22. Tersedia form textarea untuk mengisi keterangan.
23. user memilih kas yang digunakan sesuai tabel kas. (select option)
24. Apabila pembayaran kurang (Utang) user wajib mengisi tanggal tempo dan tanggal peringatan.

## Simpan Data
1. Sistem menambah record pada tabel transaksi
  - Generate kode transaksi dengan perfix OP-{kode}
  - `datetime_transaksi` sesuai form yang diisi
  - `id_supplier` dan `nama_supplier` sesuai yang diisi
  - `id_biaya_operasional` dan `nama_biaya_operasional` sesuai yang dipilih
  - `jumlah` sesuai akumulasi total
  - `pembayaran` diisi jumlah nominal uang jika kurang, diisi sesuai akumulasi total jika pas atau lebih dari nominal uang.
  - `selisih` diisi dengan selisih antara nominal uang dengan akumulasi total (jika kurang). Selisih akan Nol jika lebih atau pas.
  - `cash` diisi sesuai nominal uang yang dibayar
  - `kembalian` jika nominal uang melebihi akumulasi total
  - `status` diisi `Lunas` jika nominal uang lebih atau pas dari akumulasi total. Diisi `Utang` jika kurang.
  - `keterangan` sesuai form textarea
  - Metadata menyesuaikan
2. Sistem menambah record pada `transaksi_rincian_operasional`
  - `id_transaksi` terisi sesuai tabel transaksi
  - `rincian` terisi sesuai form rincian
  - `harga` terisi sesuai form harga
  - `qty` terisi sesuai form qty
  - `subtotal` terisi sesuai hrga * qty
  - `diskon` sesuai form diskon
  - `total` sesuai subtotal-diskon
3. Sistem menambah record pada `transaksi_pembayaran`
  - `id_transaksi` terisi sesuai tabel transaksi
  - `metode` terisi sesuai metode yang dipilih
  - `nominal` sesuai nominal pembayaran setelah dikurangi kembalian
4. Sistem menambah record pada tabel `transaksi_kas`
  - `id_transaksi` terisi sesuai tabel transaksi
  - `id_kas` sesuai yang dipilih user
  - `arah_kas` terisi "Keluar"
  - `nominal` sesuai jumlah pembayaran setelah kembalian.
  - `keterangan` sesuai form textarea
5. Sistem menambah record pada tabel `transaksi_tempo` (Hanya jika utang)
  - `id_transaksi` terisi sesuai tabel transaksi
  - `tanggal_tempo` sesuai form
  - `tanggal_peringatan` sesuai form
  
## Tampilan Tabel
- No
- Kode : dapat di click menampilkan modal detail transaksi
- Tanggal & Jam
- Biaya Operasional : dapat di click dan menampilkan detail informasi biaya operasional. Jika data BO sudah dihapus, tampilkan keterangan.
- Nominal
- Status (Lunas/Utang)
- Opsi : Detail, Edit, Hapus, Pembayaran

## Detail
Menampilkan 4 segment informasi
1. Informasi Transaksi
2. Informasi Rincian
3. Informasi Pembayaran
4. Informasi Kas
5. Metadata

## Edit
Form edit usahakan hampir sama seperti form tambah

## Hapus
- Menampilkan modal hapus.
- preview data transaksi tanpa rincian.
- Redaksi konfirmasi hapus

## Pembayaran
- Opsi ini hanya muncul jika transaksi belum lunas (Utang)
- Menampilkan modal rincian pembayaran
- Terdapat tombol untuk menambahkan data pembayaran

## Tambah Pembayaran
- Menampilkan Form :
  - Tanggal dan jam pembayaran
  - Nominal Pembayaran
  - Menampilkan juga sisa tunggakan
  - Metode pembayaran
  - Pilih kas yang digunakan
- Yang dilakukan sistem
  - Menambahkan record pada tabel `transaksi_pembayaran` dan `transaksi_kas`
  - Periksa apakah pembayaran tersebut lunas
  - Jika lunas perbaharui tabel `transaksi`
  - Perbaharui record kolom pembayaran pada transaksi

## Edit Pembayaran
- Sebagaimana proses tambah
- Sistem memeriksa ulang apakah mengubah pembayaran menyebabkan transaksi menjadi utang atau tidak.
- Perbaharui record kolom pembayaran pada transaksi

## Hapus Pembayaran
- menghapus record `transaksi_pembayaran` dan `transaksi_kas`
- Sistem memperbaharui record status `transaksi`
- Perbaharui record kolom pembayaran pada transaksi

# Rencana Pengembangan
Status: **disetujui**. Seluruh tahap selesai. Notifikasi tempo (T4) dan jurnal (T5) ditunda. Keputusan akhir ada pada bagian Jawaban Atas Keputusan.

## 1. Kondisi saat ini
- Tabel `transaksi`, `transaksi_rincian_operasional`, `transaksi_pembayaran`, `transaksi_kas`, dan `transaksi_tempo` sudah tersedia di database.
- `_Database/Schema.sql` tertinggal dari database: `transaksi_tempo` belum ada, serta `transaksi_ppn` dan `transaksi_setting` berbeda struktur.
- Enam izin Transaksi Operasional (Daftar, Detail, Tambah, Edit, Hapus, Export) sudah tersedia dan dimiliki Admin.
- Tabel `biaya_operasional` masih kosong, sehingga jenis biaya harus diisi dulu sebelum mencatat transaksi.
- Menu Operasional masih mengarah ke `index.php?Page=Transaksi`, yaitu modul lama yang memakai struktur tabel lama dan belum dapat digunakan.
- Pengecekan jumlah kas, penguncian kas, kode transaksi, persetujuan kas minus, dan cetak PDF sudah ada di fitur Mutasi Kas dan dapat dipakai ulang.

## 2. Keputusan yang diperlukan

### Penting: struktur database
| Kode | Masalah | Saran |
| --- | --- | --- |
| O1 | `transaksi_kas` tidak menyimpan pembayaran asalnya. Jika satu transaksi dibayar beberapa kali, sistem tidak tahu catatan kas mana yang harus diubah atau dihapus. | Tambah kolom `id_transaksi_pembayaran` (boleh kosong) pada `transaksi_kas`. Menghapus pembayaran otomatis menghapus catatan kasnya. |
| O2 | Form pembayaran meminta tanggal dan jam, tetapi `transaksi_pembayaran` hanya memiliki waktu pencatatan. | Tambah kolom `datetime_pembayaran`. Data yang sudah ada diisi dari `datetime_transaksi`, dan fitur Mutasi Kas ikut mengisinya. |
| O3 | `qty` hanya menerima bilangan bulat, sedangkan pemakaian listrik atau air bisa pecahan. | Diubah menjadi `decimal(15,2)`. Subtotal dibulatkan ke rupiah terdekat. |
| O4 | Satu transaksi hanya boleh memiliki satu data tempo. | `id_transaksi` pada `transaksi_tempo` diberi atribut unik. |
| O5 | `Schema.sql` tertinggal dari database. | Ketiga tabel disamakan dengan database lebih dulu, lalu diubah sesuai O1 sampai O4. |

### Aturan transaksi
| Kode | Pertanyaan | Saran |
| --- | --- | --- |
| O6 | Langkah 21 menyebut kekurangan bayar sebagai "Piutang", sedangkan bagian lain menyebut "Utang". | Selalu `Utang`. |
| O7 | Apakah supplier wajib diisi? Gaji biasanya tidak memiliki supplier. | Tidak wajib. |
| O8 | Bentuk `OP-{kode}`. | `OP-` diikuti tanggal lokal dan 5 karakter acak, contoh `OP-20270101-A7K2M`. |
| O9 | Apakah boleh belum dibayar sama sekali? | Boleh. Nominal 0 menjadi Utang penuh, sehingga metode dan kas tidak diisi serta tidak ada catatan pembayaran dan kas. |
| O10 | Pengecekan jumlah kas. | Sama seperti Mutasi Kas: ditolak jika kas tidak cukup. Yang diperiksa adalah nominal setelah dikurangi kembalian. |
| O11 | Aturan rincian. | Minimal satu rincian, qty lebih dari 0, diskon tidak melebihi subtotal, dan total transaksi lebih dari 0. Semua angka dihitung ulang di server. |
| O12 | Aturan tanggal. | Tanggal transaksi dan pembayaran tidak boleh di masa depan, dan pembayaran tidak boleh sebelum transaksinya. Tanggal tempo tidak boleh sebelum tanggal transaksi, dan tanggal peringatan tidak boleh melewati tanggal tempo. |
| O13 | Panjang keterangan. Keterangan juga disimpan pada `transaksi_kas` yang batasnya 255 karakter. | Dibatasi 255 karakter. |

### Edit, hapus, dan pembayaran
| Kode | Pertanyaan | Saran |
| --- | --- | --- |
| O14 | Edit transaksi yang sudah dibayar beberapa kali. | Bagian pembayaran pada form edit hanya dapat diubah jika pembayarannya paling banyak satu. Jika lebih, diubah melalui modal Pembayaran. |
| O15 | Total transaksi diedit menjadi lebih kecil dari yang sudah dibayar. | Jika pembayarannya paling banyak satu, kelebihannya menjadi kembalian. Jika lebih, ditolak sampai pembayarannya dikurangi. |
| O16 | Pembayaran tambahan melebihi sisa tunggakan. | Ditolak. Kembalian hanya berlaku pada pembayaran yang diisi di form transaksi. |
| O17 | Menu Pembayaran hanya muncul saat Utang, padahal pembayaran transaksi lunas juga perlu bisa diubah atau dihapus. | Menu Pembayaran selalu tampil. Tombol tambah pembayaran hanya tampil jika masih Utang. |
| O18 | Transaksi lunas kembali menjadi Utang karena pembayaran diubah atau dihapus. | Data tempo tidak dihapus saat lunas, sehingga dapat dipakai lagi. Jika belum pernah ada, form meminta tanggal tempo dan peringatan. |
| O19 | Hapus transaksi. | Rincian, pembayaran, catatan kas, dan tempo ikut terhapus, dan uangnya kembali ke kas. Konfirmasi menampilkan jumlah kas setelah dihapus. |
| O20 | Dua pengguna mengubah transaksi yang sama. | Perubahan kedua ditolak dan diminta membuka ulang form, seperti Mutasi Kas. |

### Izin dan modul lama
| Kode | Pertanyaan | Saran |
| --- | --- | --- |
| O21 | Izin mengelola pembayaran. | Satu izin baru `Pembayaran Transaksi Operasional` untuk melihat, menambah, mengubah, dan menghapus pembayaran. Hanya diberikan ke Admin. |
| O22 | Detail biaya operasional dari tabel. | Memakai izin `Detail Biaya Operasional` yang sudah ada. |
| O23 | Modul lama `_Page/Transaksi`. | Folder dan routing-nya dihapus setelah halaman baru berfungsi. `Menu.md` dan `_Partial/Menu.php` diarahkan ke `index.php?Page=TransaksiOperasional`. |

### Fitur tambahan (opsional)
| Kode | Fitur | Saran |
| --- | --- | --- |
| T1 | Cetak PDF satu transaksi, dengan kop yang sama seperti Mutasi Kas. | Dibuat. |
| T2 | Export Excel. | Dua sheet: transaksi dan rinciannya, sesuai filter. |
| T3 | Penanda tempo pada tabel: mendekati tempo (sejak tanggal peringatan) dan lewat tempo. | Dibuat, beserta filter status. |
| T4 | Notifikasi tempo pada ikon lonceng. | Ditunda, dibuat bersama utang pembelian. |
| T5 | Jurnal akuntansi. | Ditunda, diputuskan bersama jurnal stok opname (F4). |

## 3. Tahapan

### Tahap 1 - Fondasi
- Perubahan database dan `Schema.sql` (O1 sampai O5) serta izin baru (O21).
- Fitur Mutasi Kas mengisi `datetime_pembayaran` dan `id_transaksi_pembayaran`.
- Fungsi yang dipakai bersama Mutasi Kas dan Transaksi Operasional: pengecekan kas, kode transaksi, dan kop PDF.

### Tahap 2 - Halaman dan tambah transaksi
- Halaman, tabel, filter, dan perubahan menu.
- Form tambah modal-xl beserta sub modal rincian, kembalian, dan tempo.
- Modal detail transaksi dan detail biaya operasional.

### Tahap 3 - Pembayaran
- Modal pembayaran: tambah, edit, dan hapus, dengan status dan jumlah terbayar yang diperbarui otomatis.

### Tahap 4 - Edit dan hapus
- Edit seluruh data dalam satu proses dan hapus dengan ringkasan jumlah kas.

### Tahap 5 - Export, cetak, dan modul lama
- Export Excel, cetak PDF, dan penghapusan modul lama (O23).

### Tahap 6 - Evaluasi
- Alur lengkap, dua akun bersamaan, izin, zona waktu, serta tampilan desktop dan ponsel.

## 4. Catatan
- Jumlah kas hanya berkurang sebesar uang yang benar-benar dibayar. Utang belum mengurangi kas sampai dibayar.
- Kolom `cash` dan `kembalian` berasal dari form transaksi. Jika pembayaran diubah melalui modal Pembayaran, `cash` disamakan dengan jumlah terbayar dan `kembalian` menjadi 0.
- Jika jenis biaya sudah dihapus, namanya tetap tampil dari `transaksi` beserta keterangan bahwa datanya sudah dihapus.
- PPN tidak disebutkan pada dokumen, sehingga tidak dibuat pada fitur ini.

# Jawaban Atas Keputusan
O1 : Ya, setuju tambahkan `id_transaksi_pembayaran`
O2 : Ya, Setuju tambahkan `datetime_pembayaran` lakukan penyesuaian pada fitur mutasi kas yang sudah kita buat sebelumnya.
O3 : Ya, setuju
O4 : Ya Setuju
O5 : Ya, lakukan penyesuaian sesuai rencana anda
O6 : Ya, saya keliru. Ubah jadi Utang
O7 : Ya, tidak wajib
O8 : Ya, setuju
O9 : Ya setuju, jadi user tahu kewajibannya
O10: Ya, Setuju
O11: Ya Setuju
O12: Ya Setuju
O13: Ya Setuju
O14: Ya Setuju
O15: Ya Setuju
O16: Ya Setuju
O17: Ya Setuju
O18: Ya Setuju
O19: Ya Setuju
O20: Ya Setuju
O21: Ya Setuju
O22: Ya Setuju
O23: Ya Setuju

T1-T5 : Disetujui