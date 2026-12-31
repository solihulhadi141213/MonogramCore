# Menu (Navbar)

Menu yang dimaksud adalah menu utama yang ditampilkan pada bagian kiri aplikasi `_Partial\Menu.php`.
Setiap menu menggunakan icon yang relevan dengan makna fiturnya.
Ubah/sesuaikan menu berdasarkan rancangan berikut ini :

## Rancangan dan Susunan Menu

- "Dashboard" : `index.php`

### nav-heading "Master"

- "Member" : `index.php?Page=Anggota`
- "Supplier" : `index.php?Page=Supplier`
- "Kas" : `index.php?Page=Kas`
- "Biaya Operasional" : `index.php?Page=BiayaOperasional`
- "Barang" :
  - "Kategori Harga" : `index.php?Page=KategoriHarga`
  - "Master Barang" : `index.php?Page=Barang`
  - "Kode Batch" : `index.php?Page=BarangExpired`
  - "Diskon" : `index.php?Page=Diskon`

### nav-heading "Transaksi"

- "Pembelian" : `index.php?Page=Pembelian`
- "Penjualan" : `index.php?Page=Penjualan`
- "Operasional" : `index.php?Page=TransaksiOperasional`
- "Mutasi" : `index.php?Page=MutasiKas`
- "Stok Opname" : `index.php?Page=StockOpename`

### nav-heading "Laporan"

- "Rekapitulasi" :
  - "Member" : `index.php?Page=RekapAnggota`
  - "Stok Barang" : `index.php?Page=RekapStok`
  - "Biaya Operasional" : `index.php?Page=RekapTransaksi`
  - "Penjualan/Pembelian" : `index.php?Page=RekapJualBeli`
- "Keuangan" :
  - "Jurnal" : `index.php?Page=Jurnal`
  - "Buku Besar" : `index.php?Page=BukuBesar`
  - "Neraca Saldo" : `index.php?Page=NeracaSaldo`
  - "Laba/Rugi" : `index.php?Page=LabaRugi`
  - "Utang/Piutang" : `index.php?Page=UtangPiutang`

### nav-heading "Sistem"

- "Pengaturan" :
  - "Pengaturan Umum" : `index.php?Page=SettingGeneral`
  - "Email Gateway" : `index.php?Page=SettingEmail`
  - "Auto Jurnal" : `index.php?Page=AutoJurnal`
- "Akses" :
  - "Kode Fitur" : `index.php?Page=AksesFitur`
  - "Level Akses" : `index.php?Page=AksesEntitas`
  - "Akun Akses" : `index.php?Page=Akses`
- "Log Aktivitas" : `index.php?Page=Aktivitas`
- "Dokumentasi" : `index.php?Page=Dokumentasi`

### nav-heading "Lainnya"

- "Bantuan" : `index.php?Page=Help`
- "Logout" : Menampilkan modal konfirmasi logout
