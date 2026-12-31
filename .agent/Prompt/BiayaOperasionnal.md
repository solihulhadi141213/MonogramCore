# Biaya Operasional
Merupakan fitur untuk mengelola referensi master jenis biaya operasional pada tabel `biaya_operasional`

## Persiapan
- Pastikan anda sudah melihat dan mempelajari struktur tabel baru `_Database\Schema.sql`
- Pastikan aturan ijin akses sudah tercatat pada `_Database\feature_role.json` dan database.

## Halaman Utama
- Tombol Filter
- Tombol Tambah
- Card Data table Biaya Operasional

## Kolom Tabel
- No
- Biaya Operasional (Nama Biaya Operasional) : dapat di click dan menampilkan modal detail.
- Kategori
- Jumlah : Merupakan jumlah akumulasi dari tabel transaksi.
- Opsi : Detail, Edit, Hapus

## Tambah Data
- Form input text nama biaya opersaional
- Select2 kategori operasional (distinct dari tabel), namun user masih dapat mengisi biaya operasional baru.
- Textarea, deskripsi/keterangan biaya operasional.

## Edit
Hampir sama seperti form tambah, pertahankan select2.

## Hapus
Menghapus data biaya operasional tidak akan mempengaruhi transaksi yang sudah dilakukan.
Setelah menghapus data biaya operasional, pastikan `nama_biaya_operasional` pada tabel `transaksi` diperbaharui dengan nama yang paling baru.


---

# Rencana Pengembangan

Status: **disetujui**. Semua tahap selesai. Yang tersisa hanya daftar pada bagian "Yang belum selesai dari B7 dan B8". Keputusan akhir ada pada bagian Jawaban Atas Keputusan.

## 1. Kondisi saat ini
- Tabel `biaya_operasional` sudah ada di database dan masih kosong.
- Tabel `transaksi` di database sudah memiliki `id_biaya_operasional` dan `nama_biaya_operasional`. Jika biaya dihapus, `id_biaya_operasional` otomatis dikosongkan dan transaksinya tetap ada.
- `_Database/Schema.sql` tertinggal dari database: kolom `kode_transaksi`, `id_biaya_operasional`, dan `nama_biaya_operasional` pada tabel `transaksi` belum tercatat.
- Izin Daftar, Tambah, Edit, dan Hapus sudah ada. Izin **Detail Biaya Operasional** belum ada.
- Modul lama `_Page/JenisTransaksi` (11 berkas) memakai tabel `transaksi_jenis` yang sudah dihapus, sehingga tidak dapat digunakan lagi.

### Dampak penghapusan tabel lama
| Bagian | Masalah |
| --- | --- |
| Form hapus Barang | Membaca `transaksi_jual_beli_rincian` yang sudah tidak ada, sehingga form gagal dimuat. |
| Form hapus Supplier, detail dan riwayat Supplier | Membaca `transaksi_jual_beli` yang sudah tidak ada. |
| Dashboard | Ringkasan penjualan dan pembelian, grafik, serta transaksi terbaru membaca tabel dan kolom lama. |
| Modul transaksi, rekap, jurnal, dan laporan keuangan | Masih memakai struktur lama. Dibuat ulang bersama rancangan transaksi. |

## 2. Keputusan yang diperlukan
| Kode | Pertanyaan | Saran |
| --- | --- | --- |
| B1 | Nama biaya yang sama boleh didaftarkan dua kali? | Tidak. Tambahkan atribut unik pada `nama_biaya_operasional` di `Schema.sql` dan database. |
| B2 | Kolom Jumlah dihitung dari mana? | Total `transaksi.jumlah` untuk biaya tersebut, termasuk yang belum lunas. |
| B3 | Kapan nama pada `transaksi` diperbarui? | Saat biaya diedit **dan** saat dihapus: nama terakhir disalin ke `transaksi` dalam satu proses dengan perubahannya. |
| B4 | Izin detail. | Tambah `Detail Biaya Operasional` pada `feature_role.json` dan database, lalu berikan ke Admin. |
| B5 | Folder `_Page/JenisTransaksi`. | Dihapus beserta routing-nya, diganti `_Page/BiayaOperasional`. |
| B6 | `Schema.sql` tertinggal dari database. | Tabel `transaksi` pada `Schema.sql` disamakan dengan database. |
| B7 | Form hapus Barang dan Supplier. | Diperbaiki pada tahap 1. Supplier menghitung dari tabel `transaksi`. Pada Barang, jumlah transaksi tidak ditampilkan sampai tabel rincian penjualan dirancang. |
| B8 | Dashboard, serta detail dan riwayat Supplier. | Dashboard dan total transaksi pada detail Supplier disesuaikan ke tabel `transaksi` yang baru. Riwayat rincian barang Supplier menunggu rancangan transaksi. |

## 3. Tahapan

### Tahap 1 - Fondasi
- Atribut unik (B1), izin detail (B4), dan penyamaan `Schema.sql` (B6).
- Perbaikan bagian yang terdampak tabel lama (B7 dan B8).

### Tahap 2 - Biaya Operasional
- Halaman, filter, dan tabel: No, Biaya Operasional (klik untuk detail), Kategori, Jumlah, Opsi.
- Form tambah dan edit: nama, kategori (Select2 dari data yang sudah ada dan dapat diisi baru), serta deskripsi.
- Detail menampilkan deskripsi, jumlah transaksi, dan total nominalnya.
- Hapus menampilkan jumlah transaksi terkait, lalu menyalin nama terakhir ke transaksi. Edit juga memperbarui nama pada transaksi (B3).
- Hapus modul lama beserta routing-nya (B5).

### Tahap 3 - Evaluasi
- Uji alur lengkap, keterkaitan dengan tabel `transaksi`, izin, serta tampilan desktop dan ponsel.

## 4. Catatan untuk rancangan transaksi
Tidak dikerjakan pada rencana ini, tetapi perlu dipertimbangkan sebelum modul transaksi dibuat.
- `transaksi.nama_anggota` wajib diisi, padahal biaya operasional dan mutasi kas tidak memiliki anggota. Sebaiknya boleh kosong.
- `transaksi` mencatat siapa yang mengubah, tetapi belum mencatat waktunya (`UpdateAt`).
- `transaksi_rincian` belum memiliki `id_barang` dan harga pokok, sedangkan `qty` berupa bilangan bulat. Penjualan barang membutuhkan keduanya, dan stok barang memakai dua angka desimal.
- `transaksi_pembayaran` masih merujuk `id_transaksi_jual_beli` yang tabelnya sudah dihapus.
- Menghapus data Kas ikut menghapus catatan `transaksi_kas` miliknya. Sebaiknya kas yang sudah dipakai tidak dapat dihapus.

### Yang belum selesai dari B7 dan B8 (jangan terlupa)
Dikerjakan setelah tabel rincian transaksi dirancang:
- [ ] **Form hapus Barang** (`_Page/Barang/FormHapusBarang.php`): tampilkan kembali jumlah rincian transaksi yang memuat barang tersebut.
- [ ] **Riwayat rincian barang Supplier** (`TabelRiwayatRincianTransaksi.php` dan `ProsesExportRiwayatRincianTransaksi.php`): saat ini hanya menampilkan keterangan belum tersedia. Kembalikan juga tombol filter dan export di `DetailSupplier.php`.
- [ ] **Detail transaksi dari riwayat Supplier**: tanggal belum dapat diklik. Modal `ModalDetailTransaksi` di `ModalRiwayatSupplier.php` dan handler-nya di `Supplier.js` masih memakai struktur lama.

# Jawaban Atas Keputusan
B1 : Tidak. Tambahkan atribut unik
B2 : Dari tabel `transaksi` kolom `jumlah`
B3 : Ya, setuju (pada saat menghapus data dan edit)
B4 : Ya setuju
B5 : Ya, Setuju
B6 : Ya, setuju
B7 : Ya, setuju dan catat agar tidak lupa
B8 : Ya, setuju dan catat agar tidak lupa