# Laporan Pembelian Barang
Merupakan fitur laporan yang menampilkan riwayat pembelian berdasarkan item barang: barang apa yang dibeli, berapa jumlahnya, dan berapa nilainya. Jika "Laporan Estimasi Laba" menampilkan barang dari sisi penjualan, laporan ini menampilkannya dari sisi pembelian.

- Halaman : `index.php?Page=LaporanPembelianBarang`
- Menu : Rekapitulasi > Pembelian Barang
- Ijin akses : `Laporan Pembelian Barang`

## Perbedaan dengan Laporan Lain
- **Rekapitulasi Pembelian** dihitung per transaksi (supplier, PPN, status pembayaran), sedangkan laporan ini dihitung per barang.
- **Bukan laporan persediaan.** Nilainya adalah barang yang dibeli, bukan stok yang masih ada. Barang yang sudah terjual tidak mengurangi angka laporan.

## Halaman Utama
Tampilannya sama seperti "Laporan Estimasi Laba":
- Kartu ringkasan seluruh periode.
- Grafik Pembelian Bersih.
- Tabel rekapitulasi beserta baris total dan tombol export.

| Kolom | Isi |
| --- | --- |
| Jumlah Barang | Jumlah barang yang dibeli dikurangi retur, dalam satuan utama |
| Nilai Pembelian | Harga beli x QTY setelah diskon, tidak termasuk PPN |
| Retur | Nilai barang yang dikembalikan ke supplier, tidak termasuk PPN |
| Pembelian Bersih | Nilai Pembelian - Retur |

## Periode
- Pilihan periode sama seperti laporan lain, yaitu tahunan atau bulanan, dengan bawaan tahun sekarang.
- Periode tahunan menampilkan 12 bulan, dan periode bulanan menampilkan setiap tanggal pada bulan tersebut.
- Tanggal mengikuti zona waktu pengguna.

## Rincian
Klik salah satu baris tabel untuk menampilkan setiap barang yang dibeli atau diretur pada periode tersebut.
- Kolom : Tanggal, Kode, Jenis (Pembelian/Retur), Barang, QTY, Harga Beli, Diskon, dan Nilai.
- Kode menjadi tautan ke detail transaksi jika pengguna memiliki ijinnya.
- QTY dengan satuan tambahan menampilkan isinya, contoh: `10 Lusin (isi 12)`.
- Diskon dan nilai retur ditulis minus.
- Data dimuat bertahap setiap 10 baris saat digulir.

## Export
- **Rekap :** tabel rekapitulasi beserta totalnya ke Excel.
- **Rincian :** seluruh barang pada satu periode. Terdapat kolom tambahan "Jumlah (Satuan Utama)" agar dapat dijumlahkan di Excel. Data yang melebihi 5.000 baris dikirim sebagai CSV.

## Aturan Perhitungan
- Sumber data adalah `transaksi` dan `transaksi_rincian` dengan kategori `Pembelian` dan `Retur Pembelian`.
- Retur dihitung pada tanggal retur, bukan tanggal pembelian asalnya.
- Jumlah dalam satuan utama = QTY x konversi satuan.
- Stok awal, hasil import barang, dan selisih stok opname tidak termasuk karena bukan pembelian.
- Pembelian Bersih sama dengan Pembelian Bersih pada Rekapitulasi Pembelian setelah dikurangi PPN.

## File Terkait
- `_Page/LaporanPembelianBarang/LaporanPembelianBarang.php` : halaman laporan.
- `_Page/LaporanPembelianBarang/_LaporanPembelianBarang.php` : ijin, kolom, dan query.
- `_Page/Laporan/` : tampilan, periode, grafik, rincian, dan export yang dipakai bersama seluruh laporan.

## Status
Selesai dikerjakan dan diuji pada MySQL 8.4 dan MariaDB 11.4. Tidak ada perubahan struktur tabel.
