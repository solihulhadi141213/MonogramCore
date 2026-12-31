# Pembelian
Merupakan fitur untuk mencatat transaksi pembelian dari supplier

## Ketentuan umum
- Transaksi pembelian hampir sama seperti penjualan
- Yang membedakan adalah :
  - Member/anggota diganti menjadi supplier
  - Kekurangan bayar menjadi Utang
  - Tidak perlu ada nota simple pada fitur ini
  - Cegah transaksi piutang
- Transaksi Pembelian memungkinkan retur ke supplier

## Tambahan Lain
- User memungkinkan menambah barang baru dengan form minimal dan data langsung disimpan ke tabel barang
- User memungkinkan menambah supplier baru dengan form minimal dan data langsung disimpan ke tabel supplier
- Pada tabel di halaman utama menampilkan nama supplier yang bisa di click menampilkan informasi detail supplier.

## Instruksi
- Buat rencana pengembangannya
- Buat tahap pengembangannya
- Lakukan penyesuaian struktur database dengan schema (jika dibutuhkan)
- Analisis kemungkinan perubahan pada fitur lain
- Lakukan pengembangan secara bertahap


# Rencana Pengembangan
Status: **disetujui**. Tahap 1 sampai 7 selesai. Keputusan akhir ada pada bagian Jawaban Atas Keputusan.

## 1. Kondisi saat ini
- Database belum memiliki transaksi Pembelian maupun Retur Pembelian, sehingga struktur aman disesuaikan.
- `transaksi` sudah memiliki kolom supplier, cash, kembalian, dan kategori `Pembelian` serta `Retur Pembelian`. Tabel rincian, PPN, pembayaran, kas, tempo, dan retur dapat dipakai bersama Penjualan.
- `transaksi_bulk` sudah dipisahkan berdasarkan kategori, sehingga draft pembelian tidak tercampur dengan draft penjualan. Kolom untuk batch baru belum ada.
- Tujuh izin Pembelian sudah ada: Daftar, Detail, Tambah, Edit, Hapus, Retur, dan Export.
- `_Page/Pembelian` yang lama (39 file) memakai tabel yang sudah tidak ada dan auto jurnal, sehingga perlu diganti. Dari luar modul, hanya routing dan `Supplier.js` yang memanggilnya.
- Fungsi hitung diskon, PPN, retur, stok, batch, kas, tempo, export, dan PDF dari Penjualan serta Transaksi Operasional dapat dipakai kembali.

## 2. Keputusan yang diperlukan

### Struktur data dan izin
| Kode | Pertanyaan | Saran |
|---|---|---|
| L1 | Batch dari pembelian baru belum terdaftar. Bagaimana menyimpannya di draft? | Tambah kolom `no_batch`, `expired_date`, dan `reminder_date` di `transaksi_bulk`. Batch baru dibuat saat transaksi disimpan. |
| L2 | `transaksi_retur.potong_piutang` dipakai untuk apa pada pembelian? | Dipakai juga untuk bagian retur yang memotong sisa utang. Nama kolom tetap agar Penjualan tidak berubah, hanya keterangannya yang diperbarui. |
| L3 | `transaksi_retur.kondisi_barang` wajib diisi, padahal tidak diperlukan pada retur pembelian. | Diubah menjadi boleh NULL. Retur penjualan tetap mewajibkannya melalui form. |
| L4 | Izin apa yang perlu ditambah? | `Pembayaran Pembelian` dan `Cetak Pembelian`. `Cetak Invoice` hanya untuk penjualan. |

### Supplier dan barang
| Kode | Pertanyaan | Saran |
|---|---|---|
| L5 | Apakah supplier wajib dipilih? | Ya, untuk semua pembelian. Jika belum terdaftar, supplier dapat ditambahkan langsung dari form. |
| L6 | Apa isi form minimal supplier baru? | Nama (wajib), kontak, dan alamat. Memerlukan izin `Tambah Supplier`, dan supplier baru langsung terpilih. |
| L7 | Apa isi form minimal barang baru? | Kode, nama, kategori, satuan, dan harga jual per kategori (opsional). Stok awal 0 karena stok bertambah dari pembelian. Memerlukan izin `Tambah Barang`, dan barang baru langsung terpilih di rincian. |
| L8 | Bagaimana jika barang baru belum memiliki barcode? | Kode boleh dikosongkan, lalu sistem membuatkan kode unik. |
| L9 | Bagaimana jika pembelian dibatalkan setelah barang atau supplier baru dibuat? | Data barang dan supplier tetap tersimpan, sesuai ketentuan bahwa datanya langsung masuk ke tabel. |

### Harga, diskon, dan PPN
| Kode | Pertanyaan | Saran |
|---|---|---|
| L10 | Dari mana harga beli diisi? | Diketik pengguna. Isian awalnya harga pokok barang x konversi satuan. |
| L11 | Bagaimana diskon diisi? | Diketik per barang, dalam persen atau rupiah. Diskon dari menu Diskon tidak berlaku karena khusus penjualan. |
| L12 | Bagaimana PPN diisi? | Persennya diketik per transaksi dengan isian awal 0. PPN bawaan penjualan tidak dipakai karena tidak semua supplier memungut PPN. |
| L13 | Bagaimana harga pokok barang berubah setelah pembelian? | **Rata-rata tertimbang** antara stok lama dan barang yang dibeli. Contoh: stok 10 @ Rp 50.000 ditambah 10 @ Rp 60.000 menjadi Rp 55.000. Pilihan lain adalah memakai harga pembelian terakhir. |
| L14 | Apakah diskon dan PPN masuk ke harga pokok? | Diskon mengurangi harga pokok. PPN tidak dimasukkan. Jika usaha Anda bukan PKP, sebaiknya PPN dimasukkan karena tidak dapat dikreditkan. |

### Stok dan batch
| Kode | Pertanyaan | Saran |
|---|---|---|
| L15 | Kapan stok bertambah? | Saat transaksi disimpan, yaitu QTY x konversi satuan. |
| L16 | Bagaimana mengisi batch? | Opsional: tanpa batch, pilih batch yang ada, atau isi nomor batch baru beserta tanggal kedaluwarsa dan peringatannya. |
| L17 | Bagaimana jika barangnya sudah terjual, lalu pembelian diedit, dihapus, atau diretur? | Ditolak jika stok atau batch menjadi minus, dengan menyebutkan barang dan sisa stoknya. |
| L18 | Apa yang terjadi pada batch baru jika pembeliannya dihapus? | Batch ikut dihapus jika sisanya 0 dan tidak dipakai transaksi lain. Jika masih dipakai, batch tetap ada. |

### Tagihan dan pembayaran
| Kode | Pertanyaan | Saran |
|---|---|---|
| L19 | Bagaimana jika uang yang diserahkan melebihi tagihan? | Selisihnya dicatat sebagai kembalian. Kas hanya berkurang sebesar tagihan, sehingga tidak timbul piutang. |
| L20 | Bagaimana jika pembayaran kurang? | Menjadi Utang dengan tanggal jatuh tempo wajib. Utang dapat dicicil lewat modal Pembayaran. |
| L21 | Bagaimana jika kas tidak cukup? | Mengikuti Transaksi Operasional: pembayaran ditolak dan jumlah kas yang tersedia ditampilkan. |

### Retur ke supplier
| Kode | Pertanyaan | Saran |
|---|---|---|
| L22 | Bagaimana cara retur? | Sama seperti Retur Penjualan: cari pembelian lewat kode, nama barang, atau supplier, lalu pilih satu rincian dan QTY. Batasnya QTY pembelian dikurangi retur sebelumnya. |
| L23 | Bagaimana nilai retur dihitung? | Dari harga, diskon, dan PPN saat pembelian. Nilainya memotong sisa utang lebih dulu, dan sisanya diterima sebagai uang ke kas. |
| L24 | Bagaimana jika supplier belum mengembalikan uangnya? | Retur belum dapat disimpan. Sesuai ketentuan "Cegah transaksi piutang", uang harus diterima penuh, sehingga status retur selalu Lunas. |
| L25 | Dari mana barang retur diambil? | Selalu mengurangi stok dan batch asalnya. Barang rusak dari retur pelanggan tidak ada di stok, sehingga belum dapat diretur ke supplier melalui fitur ini. |

### Edit, hapus, dan tampilan
| Kode | Pertanyaan | Saran |
|---|---|---|
| L26 | Kapan pembelian dapat diedit atau dihapus? | Selama belum memiliki retur. Retur hanya dapat dihapus lalu dibuat ulang. |
| L27 | Bagaimana harga pokok setelah edit, hapus, atau retur? | Nilai pembelian yang lama dikeluarkan dari rata-rata, lalu nilai yang baru dimasukkan. Jika stoknya habis atau hasilnya tidak wajar (nol atau minus), harga pokok terakhir dipertahankan. Harga beli pada penjualan yang sudah tersimpan tidak berubah. |
| L28 | Bagaimana kode transaksinya? | Awalan `PB-` untuk pembelian dan `RB-` untuk retur, tampil di satu tabel dengan badge dan filter. |
| L29 | Cetakan apa yang disediakan? | Hanya nota A4 dengan logo 1:1, tanpa Nota Simple. |
| L30 | Apakah modul Pembelian lama boleh dihapus? | Ya, 39 file lama diganti seluruhnya. |

## 3. Aturan agar transaksi stabil
Mengikuti aturan yang sudah teruji pada Penjualan:
- Transaksi, rincian, stok, batch, harga pokok, PPN, pembayaran, kas, tempo, dan retur disimpan dalam satu proses. Jika satu gagal, semuanya dibatalkan.
- Urutan penguncian sama dengan Penjualan, sehingga pembelian dan penjualan barang yang sama dapat berjalan bersamaan.
- Total dihitung ulang di server. Simpan ganda dan perubahan dari form yang sudah usang ditolak.
- Rumus yang selalu berlaku:
  - `jumlah = total semua rincian + PPN`
  - Pembelian: `selisih = jumlah - pembayaran - semua potongan retur`, dengan status Lunas atau Utang.
  - Retur: `pembayaran = jumlah - potongan utang`, `selisih = 0`, dengan status Lunas.

## 4. Pengaruh pada fitur lain
| Fitur | Perubahan |
|---|---|
| Penjualan | Fungsi bersama diberi parameter, tanpa mengubah cara kerja. Alurnya diuji ulang. |
| Barang | Harga pokok berubah otomatis setelah pembelian. Pilihan barang dapat dibuka dengan izin Pembelian. |
| Kode Batch | Batch baru muncul dari pembelian, dan QTY-nya ikut berubah. |
| Supplier | Riwayat rincian barang, export, dan detail transaksi yang tertunda (catatan B8) diaktifkan. |
| Kas | Pembelian mengurangi kas, sedangkan uang retur menambahnya. |
| Dashboard | Kartu Pembelian sudah siap. Grafik bulanan sudah dikurangi retur, baik penjualan maupun pembelian (G4). |
| Pemeriksaan Data | Ditambahkan juga untuk pembelian dan returnya. |
| Belum diperbaiki | `UtangPiutang`, `TransaksiJualBeli`, dan Rekap Penjualan Pembelian tetap memakai struktur lama sampai dirancang ulang. |

## 5. Saran tambahan
| Kode | Saran | Kapan |
|---|---|---|
| G1 | Nomor faktur supplier (opsional), dengan peringatan jika nomor yang sama sudah tercatat untuk supplier itu. Memerlukan kolom `nomor_faktur` di `transaksi`. | Tahap 1 dan 3 |
| G2 | Peringatan jika harga jual lebih rendah daripada harga pokok baru, agar harga jual dapat segera disesuaikan. | Tahap 3 |
| G3 | Harga pembelian terakhir dari supplier yang sama tampil saat mengisi rincian. | Tahap 3 |
| G4 | Grafik Dashboard dikurangi retur agar sama dengan kartunya. | Tahap 7 |
| G5 | Riwayat keluar masuk stok (V6 dari Penjualan). Memerlukan tabel baru. | Rencana tersendiri setelah Pembelian |
| G6 | Notifikasi tempo utang dan piutang pada ikon lonceng (T4 dari Transaksi Operasional). | Rencana tersendiri setelah Pembelian |

## 6. Tahapan

### Tahap 1 - Fondasi (selesai)
- Backup database, periksa kesamaan `Schema.sql` dengan database, sesuaikan struktur (L1 sampai L3, serta G1), lalu perbarui `Schema.sql`.
- Tambah izin baru (L4) ke `feature_role.json` dan database.
- Fungsi bersama untuk pembelian, harga pokok rata-rata, dan batch baru.

### Tahap 2 - Halaman utama dan navigasi (selesai)
- Ganti modul lama. Tabel, filter, paging, modal detail pembelian, modal detail supplier, dan halaman detail.

### Tahap 3 - Tambah pembelian (selesai)
- Rincian lewat `transaksi_bulk`, scan barcode, batch, diskon, PPN, supplier baru, dan barang baru.
- Simpan beserta stok, batch, harga pokok, kas, utang, dan tempo.

### Tahap 4 - Pembayaran, edit, dan hapus (selesai)
- Cicilan utang, edit dengan draft terpisah, dan hapus dengan pengembalian stok, batch, harga pokok, serta kas.

### Tahap 5 - Retur pembelian (selesai)
- Pencarian pembelian, batas QTY, pemotongan utang, penerimaan uang, dan hapus retur.

### Tahap 6 - Nota, export, dan Supplier (selesai)
- Nota A4, export Excel (transaksi, rincian, dan retur), serta riwayat rincian barang Supplier.

### Tahap 7 - Evaluasi (selesai)
- Pembelian dan penjualan barang yang sama secara bersamaan, simpan ganda, serta operasi acak.
- Cocokkan stok, batch, harga pokok, kas, dan utang. Periksa izin, zona waktu, Dashboard, desktop, dan ponsel.
- Uji ulang Penjualan dan Transaksi Operasional.

Hasil:
- Ditambahkan Pemeriksaan Data pembelian (izin `Detail Pembelian`), dan grafik Dashboard dikurangi retur.
- Operasi acak oleh dua pengguna bersamaan menghasilkan stok, batch, kas, dan utang yang cocok. Harga pokok cocok pada uji yang hanya berisi pembelian dan retur pembelian.
- Diperbaiki: keranjang pengguna lain ikut terkunci saat transaksi disimpan sehingga sesekali muncul pesan kesalahan server (deadlock). Query keranjang kini memakai indeks pemilik keranjang, dan pengisian keranjang diulang otomatis jika tetap bertabrakan.
- Belum diuji melalui Apache/WAMP dan printer.

# Jawaban Atas Keputusan
L1-L30 : Disetujui sesuai saran
G1-G6 : Disetujui dengan waktu pengerjaan sesuai tabel saran tambahan

L13 : Harga pokok memakai rata-rata tertimbang.
L14 : PPN tidak dimasukkan ke harga pokok.
