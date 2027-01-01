# Perbaikan Tampilan Halaman `index.php?Page=Pembelian`
- Halaman Utama
  - Pada tabel pembelian, kolom yang ditampilkan :
    - No
    - Kode
    - Tanggal & Jam
    - Transaksi (Pembelian / Retur Pembelian)
    - Supplier
    - Jumlah
    - Pembayaran
    - Selisih
    - Status
    - Opsi
## Modal Detail Transaksi Pembelian
- Informasi Transaksi :
  - Kode
  - Tanggal
  - Supplier
  - Nomor Faktur
  - Keterangan
  - Status
- Ringkasan Transaksi
  - PPN
  - Total Tagihan
  - Sudah Dibayar
  - Sisa Utang
  - Cash
  - Kembalian
- Rincian Barang

**keterangan :** Buat agar `Informasi Transaksi` dan `Ringkasan Transaksi` sejajar dengan dibungkus kotak di masing-masing segment

## Tambah Penjualan
- Tombol kembali di simpan di atas kanan di luar card sejajar judul halaman
- Form scan diganti dengan tombol "Scan", diletakan sebelah Tambah Rincian
- Tombol menampilkan modal Form scan, auto focus saat modal muncul
- Pada Card "Tambah Pembelian" tambahkan card footer yang berisi informasi Total Rincian Di kanan.
- Card pembayaran di bagi menjadi 2 card, yaitu Informasi Transaksi dan Pembayaran.
- Ditampilkan sejajar dengan "col-md-6"
- Card Informasi Transaksi berisi :
  - Form Supplier
  - Form Tanggal
  - Form Jam
  - Form PPN
  - Form Keterangan
- Card Pembayaran Berisi :
  - Total Rincian
  - Nominal PPN
  - Total Tagihan
  - Cash, form diletakan di kanan label agar sejajar
  - Kembalian
  - Di card footer tombol simpan dan reset ditampilkan 50:50

Status: **selesai** untuk halaman Pembelian.
