# Penjualan
Merupakan fitur untuk mencatat transaksi penjualan.

## Hal Penting
- Saya mengharapkan, pemindahan halaman pada fitur ini menggunakan javascript sehingga tidak perlu reload halaman.
- Transaksi Penjualan tidak akan menghasilkan Utang namun memungkinkan Piutang.
- Transaksi Retur Penjualan tidak akan menghasilkan Piutang Namun memungkinkan Utang.

## Persiapan
- Periksa struktur tabel di schema dan database
- Sesuaikan aturan ijin akses pada `_Database\feature_role.json` dengan dtabase.

## Halaman Utama
- Tombol Export
- Tombol Filter
- Tombol Tambah
- Card Data Tabel Transaksi Penjualan
- Pagging

## Tabel
Tabel pada halaman ini menampilkan transaksi
- No
- Kode : Dapat di click dan menampilkan modal detail penjualan
- Tanggal & Jam
- Member : Dapat di click dan menampilkan modal detail member
- Jumlah
- Pembayaran
- Selisih
- Status
- Opsi : Detail, Edit, Hapus, Cetak Nota
- Cetak Nota :
  - Nota Simple
  - Nota Besar (Lengkap)

## Modal Detail Penjualan
- Ketika user click kode atau detail pada opsi, sistem menampilkan modal detail.
- Terdapat tombol lihat selengkapnya.
- Terdapat tombol cetak : Nota Simple, Nota Besar (Lengkap)
- Click tombol selengkapnya menampilkan halaman detail transaksi penjualan

## Ketika click Tambah
- User click tombol tambah
- Sistem Menampilkan Dua Opsi : Penjualan atau Retur Penjualan. 
- Buat tampilan modal ini menjadi lebih baik dan jelas.

### Tambah Transaksi Penjualan
- Setelah memilih Opsi Penjualan, sistem menampilkan halaman form tambah penjualan.
- Halaman Tambah Transaksi Penjualan :
  - Tombol Kembali : Kembali ke halaman Transaksi Penjualan
  - Tombol Tambah Rincian
  - Card Data Tabel Rincian
    - No
    - Kode Barang
    - Nama Barang
    - Harga
    - QTY+Satuan
    - Subtotal
    - Diskon (Rp)
    - Jumlah
    - Opsi : Edit, Hapus
  - Card Form Transaksi Penjualan
    - Select2 Memilih member
    - Tanggal & Jam Transaksi (Default sekarang)
    - Mengisi PPN, jika ada default
    - Total Tagihan : Terisi sesuai rincian (diperbaharui sesuai rincian dan PPN)
    - Cash : Nominal uang pembayaran (Input text dengan format Rp 00.000)
    - Kembalian : Total Tagihan-cash
    - Metode Pembayaran : Select Option
    - Kas : Pilih Kas Yang Digunakan
    
  - Tombol Simpan
  - Tombol Reset (Mengosongkan transaksi dari awal dan mengembalikan form)
- Tambah rincian
  - Select2 untuk mencari item barang
  - Select Option Untuk memilih harga
  - Input text untuk QTY
  - Jika ada diskon otomatis menampilkan jumlah diskon RP dan persennya.
  - Menampilkan subtotal dan total
  - Tombol Simpan untuk menambahkan data ke `transaksi_bulk`
  - Sistem memperbaharui tabel rincian pada form jika sudah disimpan
- Simpan Transaksi :
  - Sistem menambahkan record pada data transaksi, rincian, kas, ppn (jika ada)
### Transaksi Retur Penjualan
- Setiap retur penjualan perlu dicatat pada transaksi retur penjualan
- Setiap retur penjualan harus memiliki referensi transaksi
- Satu transksi retur penjualan berlaku untuk 1 rincian transaksi
- Jika memiliki lebih dari 1 rincian maka tambah transaksi retur lagi dengan referensi yang sama.

### Tambah Transaksi Retur Penjualan
- Ketika user memilih opsi retur penjualan, sistem menampilkan modal retur penjualan.
- User mencari/memilih transaksi penjualan sebelumnya (Select2) melalui kode transaksi, nama barang, atau nama member.
- User memilih item rincian barang yang akan di retur sesuai transaksi yang dipilih.
- Sistem menampilkan rincian kode barang, No batch nama barang, harga, qty, diskon
- User mengisi QTY yang akan diretur
- Sistem menampilkan Jumlah nominal uang yang harus dikembalikan.
- User memasukan nominal yang dikembalikan
- User memilih sumber kas
- User menyimpan transaksi.
- Sistem menyimpan transaksi, rincian, kas dan transaksi_retur
- Sistem memperbaharui stok
- Sistem menampilkan ulang tabel dan toast jika berhasil.



# Rencana Pengembangan
Status: **disetujui**. Tahap 1 sampai 7 selesai. Keputusan akhir ada pada bagian Jawaban Atas Keputusan.

## 1. Kondisi saat ini
- Database lebih baru daripada `_Database/Schema.sql`: `transaksi_rincian` sudah memakai struktur baru dan `transaksi_retur` sudah ada, tetapi keduanya belum tercatat di `Schema.sql`. Tabel lain sama nama kolom dan tipenya.
- `transaksi_rincian`, `transaksi_bulk`, `transaksi_ppn`, dan `transaksi_setting` masih kosong, sehingga aman disesuaikan.
- `transaksi_retur` hanya menghubungkan dua transaksi. Rincian mana yang diretur belum tercatat, sehingga batas QTY retur tidak dapat dihitung dengan pasti.
- `qty` di `transaksi_rincian` berupa bilangan bulat, sedangkan stok, batch, dan `transaksi_bulk` memakai desimal.
- Harga beli saat transaksi, kode barang, dan nilai konversi satuan belum tersimpan di rincian.
- Belum ada halaman untuk mengatur PPN bawaan.
- Delapan izin terkait (Daftar, Detail, Tambah, Edit, Hapus, Export, Retur Penjualan, dan Bayar Utang Piutang) sudah ada di JSON dan database.
- `_Page/Penjualan` yang lama (40 file) memakai struktur lama dan auto jurnal, sehingga perlu diganti. `Pembelian` dan `UtangPiutang` yang juga lama masih memanggil beberapa file di dalamnya.
- Dashboard sudah menghitung Penjualan dan Retur Penjualan secara terpisah dari kolom `jumlah`.
- Kas, kode transaksi, metode, tempo, pembayaran bertahap, export, dan PDF dapat memakai pola Transaksi Operasional.

## 2. Keputusan yang diperlukan

### Struktur data
| Kode | Pertanyaan | Saran |
|---|---|---|
| P1 | Kolom apa yang ditambah di `transaksi_rincian`? | `kode_barang`, `harga_beli` per satuan utama, `konversi`, dan `ppn_rp`. `qty` menjadi desimal (15,2). Riwayat, laba, dan nota tetap benar walaupun data barang berubah atau dihapus. |
| P2 | Kolom apa yang ditambah di `transaksi_retur`? | `id_transaksi_rincian` (rincian yang diretur), `potong_piutang`, dan `kondisi_barang`. `id_transaksi_retur` dibuat unik karena satu retur hanya untuk satu rincian. |
| P3 | Bagaimana jika penjualan yang memiliki retur dihapus? | Ditolak sampai returnya dihapus. Relasi referensi diubah dari CASCADE menjadi RESTRICT, karena sekarang yang terhapus hanya penghubungnya dan transaksi retur tertinggal tanpa referensi. |
| P4 | Kolom apa yang ditambah di `transaksi_bulk`? | Kategori harga, satuan multi, batch, diskon persen, dan `id_transaksi` (diisi saat mengedit). Draft tambah dan draft edit tidak tercampur. |

### Stok, harga, dan diskon
| Kode | Pertanyaan | Saran |
|---|---|---|
| P5 | Kapan stok berkurang? | Saat transaksi disimpan, bukan saat barang masuk ke `transaksi_bulk`. |
| P6 | Bagaimana jika stok tidak cukup? | Ditolak dan disebutkan barang serta sisa stoknya. Stok tidak boleh minus. |
| P7 | Apakah penjualan dapat memakai satuan multi (contoh: Lusin)? | Ya. Harga = harga satuan utama x konversi, dan stok berkurang QTY x konversi. |
| P8 | Bagaimana memilih batch? | Pilihan opsional. Sistem menyarankan batch `Terdaftar` yang paling dekat kedaluwarsa, batch kedaluwarsa tidak dapat dipilih, dan QTY batch ikut berkurang. Satu baris hanya untuk satu batch. |
| P9 | Apakah kasir boleh mengetik harga sendiri? | Tidak. Harga hanya dipilih dari kategori harga barang. |
| P10 | Bagaimana jika ada beberapa diskon aktif? | Dipakai satu diskon terbesar yang berlaku pada waktu transaksi. Diskon khusus member hanya berlaku jika member berstatus Aktif dipilih. |
| P11 | Bagaimana jika member atau waktu transaksi diganti setelah rincian diisi? | Diskon semua rincian dihitung ulang dan perubahan total ditampilkan. |
| P12 | Bagaimana jika harga atau diskon berubah saat transaksi belum disimpan? | Server menghitung ulang saat menyimpan. Jika total berbeda, transaksi belum disimpan dan kasir diminta memeriksa total yang baru. |
| P13 | Apakah boleh menjual saat sesi stok opname berjalan? | Boleh, dengan peringatan. Barang yang terjual di antara penghitungan dan input opname dapat membuat hasil hitung tidak sesuai. |

### Tagihan dan pembayaran
| Kode | Pertanyaan | Saran |
|---|---|---|
| P14 | Bagaimana PPN dihitung? | Ditambahkan di atas harga: (subtotal - diskon) x persen PPN, dibulatkan ke rupiah. Persennya dapat diubah di form dan boleh 0. |
| P15 | Di mana PPN bawaan diatur? | Tombol Pengaturan PPN di halaman Penjualan, disimpan ke `transaksi_setting`, dengan izin baru `Pengaturan Penjualan`. |
| P16 | Rumus kembalian tertulis Total Tagihan - Cash. | Dibalik menjadi Cash - Total Tagihan. Jika cash kurang, yang tampil adalah Sisa Piutang. |
| P17 | Siapa yang boleh berpiutang? | Hanya member, dan tanggal jatuh tempo wajib diisi. Pembeli umum harus lunas. |
| P18 | Apakah piutang dapat dicicil? | Ya, dengan modal Pembayaran seperti Transaksi Operasional dan izin baru `Pembayaran Penjualan`. |

### Retur
| Kode | Pertanyaan | Saran |
|---|---|---|
| P19 | Berapa batas QTY retur? | QTY terjual dikurangi semua retur sebelumnya untuk rincian yang sama. |
| P20 | Bagaimana nominal retur dihitung? | Dari harga, diskon, dan PPN saat penjualan, sebanding dengan QTY retur. Retur terakhir memakai sisa nominal agar jumlah semua retur tepat sama dengan penjualannya. |
| P21 | Bagaimana jika penjualannya masih piutang? | Nilai retur memotong sisa piutang lebih dulu. Hanya sisanya yang dikembalikan sebagai uang. |
| P22 | Bagaimana jika uang dikembalikan sebagian? | Kekurangannya tercatat sebagai Utang dengan tanggal tempo, dan dapat dilunasi lewat modal Pembayaran. |
| P23 | Apakah semua barang retur kembali ke stok? | Pilih kondisi: `Layak Jual` menambah stok dan batch asalnya, `Rusak` hanya dicatat. |
| P24 | Apakah ada batas waktu retur? | Tidak ada, kecuali Anda ingin menentukan jumlah hari. Waktu retur tidak boleh sebelum waktu penjualan. |

### Edit, hapus, dan tampilan
| Kode | Pertanyaan | Saran |
|---|---|---|
| P25 | Kapan penjualan dapat diedit? | Selama belum memiliki retur. Stok lama dikembalikan lalu stok baru dikurangi dalam satu proses. Jika pembayarannya lebih dari satu, pembayaran diubah lewat modal Pembayaran. |
| P26 | Apakah retur dapat diedit? | Tidak, hanya dapat dihapus lalu dibuat ulang. Ini mencegah perhitungan ganda pada stok, piutang, dan kas. |
| P27 | Apa akibat menghapus transaksi? | Hapus penjualan mengembalikan stok, batch, dan kas. Hapus retur menarik kembali stok, piutang, dan kas; ditolak jika stoknya sudah tidak cukup. |
| P28 | Apakah retur tampil di tabel yang sama? | Ya, dengan badge kategori dan filter Penjualan atau Retur. Kode memakai awalan `PJ-` dan `RJ-`. |
| P29 | Berapa ukuran nota? | Nota Simple mengikuti ukuran kertas (lihat Jawaban Atas Keputusan), Nota Besar A4 dengan logo 1:1. |
| P30 | Apakah modul lama boleh dihapus? | Ya, seluruh `_Page/Penjualan` lama diganti. Bagian `Pembelian` dan `UtangPiutang` yang memanggilnya tidak berfungsi sampai dirancang ulang. |

## 3. Aturan agar transaksi stabil
Aturan berikut menjadi bagian dari pengerjaan, bukan fitur tambahan.

- **Satu proses:** transaksi, rincian, stok, batch, PPN, pembayaran, kas, tempo, dan retur disimpan bersama. Jika satu gagal, semuanya dibatalkan.
- **Penguncian berurutan:** urutannya selalu kas, transaksi, barang, lalu batch, masing-masing dari ID terkecil. Dua kasir tidak dapat menjual stok terakhir yang sama dan tidak saling mengunci.
- **Hitungan dari server:** harga, diskon, PPN, total, dan batas retur tidak pernah diambil dari browser.
- **Simpan ganda:** klik dua kali atau koneksi lambat tidak membuat dua transaksi. Pada penjualan, isi `transaksi_bulk` dikunci dan dihapus dalam proses simpan yang sama; edit, pembayaran, retur, dan hapus memakai penanda versi data yang berubah setelah penyimpanan pertama.
- **Data berubah:** edit, hapus, bayar, dan retur ditolak jika data sudah diubah pengguna lain sejak form dibuka.
- **Rumus yang selalu berlaku:**
  - `total rincian = harga x qty - diskon`
  - `jumlah = total semua rincian + PPN`
  - Penjualan: `selisih = jumlah - pembayaran - semua potong_piutang`, dengan status Lunas atau Piutang.
  - Retur: `selisih = jumlah - potong_piutang - pembayaran`, dengan status Lunas atau Utang.
- **Kas:** hanya uang yang benar-benar diterima yang dicatat, tanpa kembalian. Pengembalian uang memeriksa jumlah kas seperti Transaksi Operasional.
- **Nilai penjualan tetap:** retur tidak mengubah `jumlah` penjualan aslinya, sehingga Dashboard tidak menghitung retur dua kali.

## 4. Saran tambahan
| Kode | Saran | Kapan |
|---|---|---|
| V1 | Scan barcode: kode barang yang cocok langsung masuk ke rincian, dan scan berikutnya menambah QTY. | Tahap 3 |
| V2 | Draft tidak hilang saat halaman ditutup karena tersimpan di `transaksi_bulk` untuk setiap pengguna. | Tahap 3 |
| V3 | Tombol nominal cepat (Uang Pas, 50.000, 100.000). | Tahap 3 |
| V4 | Tombol cetak nota langsung muncul setelah transaksi tersimpan. | Tahap 6 |
| V5 | Pemeriksaan data: menampilkan transaksi yang jumlah, pembayaran, kas, atau returnya tidak cocok. | Tahap 7 |
| V6 | Riwayat keluar masuk stok (penjualan, retur, opname) agar perubahan stok dapat ditelusuri. Memerlukan tabel baru. | Setelah Pembelian |
| V7 | Tahan transaksi, sehingga satu kasir dapat melayani beberapa pembeli sekaligus. | Ditunda |
| V8 | Tukar barang dan poin member. | Ditunda |

## 5. Tahapan

### Tahap 1 - Fondasi (selesai)
- Backup database, sesuaikan struktur (P1 sampai P4), lalu samakan `Schema.sql` dengan database.
- Tambah izin baru ke `feature_role.json` dan database.
- Buat fungsi hitung tagihan, diskon, PPN, stok, dan batch yang dipakai bersama oleh penjualan dan retur.

### Tahap 2 - Halaman utama dan navigasi (selesai)
- Ganti modul lama. Halaman utama, form, dan detail berpindah lewat JavaScript tanpa reload, dan tombol Kembali di browser tetap berfungsi.
- Tabel, filter, paging, modal detail penjualan, modal detail member, halaman detail, dan pengaturan PPN.

### Tahap 3 - Tambah penjualan (selesai)
- Modal pilihan Penjualan atau Retur, form penjualan, rincian lewat `transaksi_bulk`, scan barcode, dan reset.
- Simpan transaksi beserta stok, batch, PPN, kas, piutang, dan tempo.

### Tahap 4 - Pembayaran, edit, dan hapus (selesai)
- Harga dan harga beli barang yang tidak diganti saat edit tetap memakai nilai saat transaksi dibuat; diskon dihitung ulang hanya jika member atau waktunya diganti.
- Cicilan piutang, edit dengan draft terpisah, dan hapus dengan pengembalian stok serta kas.

### Tahap 5 - Retur penjualan (selesai)
- Pencarian transaksi berdasarkan kode, nama barang, atau member, lalu pilih rincian dan QTY.
- Pemotongan piutang, pengembalian uang, utang retur, kondisi barang, dan hapus retur.

### Tahap 6 - Nota dan export (selesai)
- Nota Simple berupa halaman HTML dinamis dengan pengaturan zoom, Nota Besar, dan export Excel berisi transaksi, rincian, serta retur.
- Setelah penjualan baru tersimpan, tampil kembalian beserta tombol cetak nota (V4).

### Tahap 7 - Evaluasi (selesai)
- Dua kasir menjual stok terakhir bersamaan, retur bersamaan, dan simpan ganda.
- Operasi acak, lalu cocokkan stok, batch, kas, piutang, dan utang.
- Izin, zona waktu, Dashboard, riwayat member, tampilan desktop, dan ponsel.
- Pemeriksaan Data (V5) berupa modal pada halaman daftar dan memakai izin `Detail Penjualan`.
- Hasil: tidak ada selisih stok, batch, kas, piutang, dan utang setelah operasi acak dua pengguna.

## 6. Catatan
- Sebelum dipakai, isi harga jual, stok, dan minimal satu kas.
- Izin tambah dan hapus retur mengikuti `Retur Penjualan`. Izin baru hanya `Pembayaran Penjualan` dan `Pengaturan Penjualan`.
- Auto jurnal tidak dibuat. Laba dihitung dari `harga_beli` yang tersimpan di rincian.
- Setelah Tahap 5, tampilan jumlah transaksi pada form hapus barang dapat dilengkapi (catatan B7).

# Jawaban Atas Keputusan
P1-P30 : Disetujui sesuai saran
V1-V8 : Disetujui dengan waktu pengerjaan sesuai tabel saran tambahan

P29 : Nota Simple tidak memakai ukuran tetap. Nota ditampilkan sebagai halaman HTML dinamis, lebarnya mengikuti kertas, ukuran font mengikuti lebar tersebut, dan pengguna cukup mengatur persentase zoom saat mencetak.
