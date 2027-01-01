# Update Riwayat Transaksi
Berikut ini adalah rencana pengembangan, update untuk fitur :
- Member
- Supplier
- Kas
- Barang
- Kode Batch
- Biaya Operasional

## Penitng
- Kemungkinan perubahan tidak mempengaruhi tabel namun memerlukan logika tajam yang kompleks.
- Karena kemungkinan banyak, lakukan bertahap.
- Sangat Diperlukan saran anda.

## Hal yang perlu diperhatikan
- Kemungkinan diperlukan ijin akses fitur tambahan.
- istilah opsi pada masing-masing fitur yang akan diperbaharui mungkin berbeda.
- Fungsi fitur dan kegunaanya perlu dicatat pada dokumentasi agar tidak ada fitur yang tersembunyi.
- File excel yang diexport perlu menampilkan judul data dengan spesifik, sehingga user tahu data apa ini. Misalnya Riwayat Transaksi Batik ABC.

## Tujuan Update dan fungsi fiturnya
### Member
- User ingin tahu riwayat transaksi yang dilakukan oleh seorang member, sehingga diperlukan opsi untuk menampilkan riwayat transaksi berdasarkan member tersebut serta jumlah totalnya. 
- User ingin tahu, barang apa saja yang di beli oleh member tersebut, harga yang didapat dan diskon yang telah diberikan.
- Ini juga sekaligus mengetahui berapa hutang member tersebut kepada toko (jika berhutang)
- Antar mukanya, mungkin ketika user click opsi terdapat opsi dropdown tambahan yang kemudian menampilkan modal riwayat tersebut dan memungkinkan melakukan export.

### Supplier
- Begitu halnya dengan supplier. User ingin tahu riwayat transaksi yang pernah dilakukan bersama supplier tersebut.
- User juga ingin tahu berapa transaksi yang pernah dilakukan bersama supplier tersebut.
- User juga ingin tahu, barang apa saja yang pernah dibeli dari supplier tersebut, berapa harganya, berapa diskon yang pernah didapat.
- Cara kerjanya user click opsi pada salah satu supplier, kemudian perlu ada menu opsi tambahan.
- Data ditampilkan dalam bentuk modal dan data dapat di export.

### Kas
- Jika Laporan kas, menampilkan distribusi transaksi dengan informasi kas berdasarkan periode maka fitur kas perlu menampilkan bagaimana riwayat keluar masuknya uang berdasarkan jenis kas itu sendiri.
- User ingin mengetahui bagaimana perjalanan penambahan dan pengurangan kas berangkasnya atau kas bank nya, kode transaksi yang terlibat dan tanggal kapan berkurang dan bertambah.
- Cara kerjanya sama, pada data master kas terdapat opsi tambahan yang jika di click akan menampilkan modal berisi tabel riwayat mutasi.
- Data dapat di export ke file excel

### Barang
- Begitu halnya barang, user ingin mengetahui riwayat penjualan dan pembeliannya.
- User ingin tahu kapan barang di beli dan dijual.
- User ingin tahu kepada siapa barang dijual dan dari siapa barang dibeli.
- User ingin tahu, berapa harga yang diperoleh saat dibeli dan berapa harga yang pernah diberikan pada saat dijual.
- Cara kerjanya sama, melalui opsi per barang, user click salah satu menu dropdown dan menampilkan modal.
- Data juga sama bisa di export.

### Kode Batch
- Untuk kode batch, user ingin tahu kapan dan bagaimana rincian transaksi penjualan dan pembelian untuk kode batch tersebut. 
- Konsepnya sama seperti fitur lain.
- Terdapat opsi baru pada dropdown. Jika di click maka akan muncul modal untuk menampilkan riwayat transaksinya.
- Terdapat tombol export ke file excel.

### Biaya Operasional.
- Berbeda dengan rekap biaya operasional, fitur ini menampilkan riwayat transaksi berdasarkan jenis biaya operasional yang dipilih.
- Konsepnya sama seperti fitur lain, terdapat opsi tambahan pada tabel.
- Jika di click akan menampilkan modal data riwayat transaksi.
- Terdapat tombol export ke file excel.



# Keputusan
- R1 : Satu izin baru per fitur untuk melihat dan export, misalnya `Riwayat Member`.
- R2 : Semua periode waktu dari terbaru ke terlama dengan infinity scroll, tanpa filter periode.
- R3 : Retur tampil di antara baris lain, ditandai sebagai retur, nominal minus berwarna merah.
- R4 : Utang member dan supplier adalah posisi saat ini.
- R5 : Utang toko ke member karena retur tampil terpisah.
- R6 : PPN kolom tersendiri, jumlah transaksi termasuk PPN.
- R7 : Riwayat kas memakai tanggal pembayaran, sama dengan Laporan Kas.
- R8 : Saldo pada riwayat kas memerlukan izin `Lihat Saldo Kas`.
- R9 : Harga beli pada riwayat barang dan kode batch memerlukan izin `Lihat Harga Pokok`.
- R10: Riwayat pada halaman detail supplier dipertahankan, nama file exportnya diperbaiki.
- R11: Kode bersama berada di `_Page/Riwayat`.
- R12: Excel memuat judul spesifik, ringkasan, dan satu sheet untuk setiap tab.
- S1 : Tab Stok Opname pada riwayat barang.
- S2 : Peringatan saat menghapus data yang sudah memiliki transaksi.
- S3 : Harga beli terakhir, terendah, dan tertinggi pada riwayat barang.

# Tahapan
1. Fondasi dan Member (selesai)
2. Supplier dan Biaya Operasional (selesai). Riwayat supplier juga memuat biaya operasional yang memakai supplier tersebut.
3. Kas (selesai). Tanpa izin `Lihat Saldo Kas`, total masuk dan keluar ikut disembunyikan karena selisihnya adalah saldo.
4. Barang dan Kode Batch, termasuk S1 dan S3 (selesai)
5. Evaluasi dan dokumentasi (S2) (selesai)