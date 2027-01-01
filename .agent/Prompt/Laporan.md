# Laporan
Merupakan halaman yang digunakan oleh ijin akses tertentu untuk dapat memperoleh informasi hasil rekapitulasi dan analisis yang berkaitan dengan Rekapitulasi Biaya Operasional, Rekapitulasi Transaksi Pembelian, Rekapitulasi Transaksi Penjualan, Laporan Kas, Estimasi Laba, Laba Rugi dan Utang Piutang.

## Persiapan
- Perbaiki Menu kiri agar sesuai dengan `.agent\Prompt\Menu.md`
- Pelajari tampilan Fitur Log Aktivitas sebagai referensi

## Penjelasan Periode Data
- Semua fitur laporan di filter berdasarkan periode.
- Periode ada 2 pilihan, Tahunan dan bulanan.
- Periode tahunan menampilkan nama-nama bulan di tahun terpilih.
- Periode Bulanan menampilkan tanggal pada periode bulan yang dipilih.

## Cara Kerja
- Semua fitur laporan Secara default, periode Tahunan dan merujuk ke tahun sekarang
- User dapat mengubah periode tahunnya
- User dapat mengubah periode menjadi bulanan dan memilih Tahun dan Bulannya.
- Tampilan grafik dan tabel akan menyesuaikan periode.
- Jika memilih salah satu baris tabel akan menampilkan modal yang berisikan tabel data transaksi
- Terdapat tombol export untuk export transaksi tersebut ke format excel

## Tujuan
**1. Rekapitulasi Biaya Operasional :** Mengetahui besarnya biaya operasional berdasarkan periode waktu (tahunan atau bulanan)
**2. Rekapitulasi Pembelian :** Mengetahui besarnya besarnya transaksi pembelian berdasarkan periode waktu (tahunan atau bulanan)
**3. Rekapitulasi Penjualan :** Mengetahui besarnya besarnya transaksi Penjualan berdasarkan periode waktu (tahunan atau bulanan)
**4. Laporan Kas :** Mengetahui besarnya besarnya kas pada masing-masing jenis kas berdasarkan periode waktu (tahunan atau bulanan)
**5. Estimasi Laba :** Mengetahui besarnya laba penjualan dari margin harga jual dan harga pokok berdasarkan periode waktu (tahunan atau bulanan)
**6. Laba Rugi :** Mengetahui selisih pendapatan penjualan dikurangi biaya operasional dan harga pokok penjualan berdasarkan periode waktu (tahunan atau bulanan)
**7. Utang Piiutang :** Mengetahui besarnya utang dan piutang transaksi pada penjualan dan pembelian berdasarkan periode waktu (tahunan atau bulanan)

## Instruksi tambahan
- Sesuaikan masing-masing kolom tabel agar informatif dan mudah dipahami.



# Rencana Pengembangan

Status: **disetujui** (N1-N19 dan J1-J3). Seluruh tahap (1 sampai 6) selesai.

## Kondisi Saat Ini

| Bagian | Temuan |
| --- | --- |
| Menu Laporan | Masih berisi Member, Stok Barang, Transaksi, Jual Beli, Jurnal, Buku Besar, Neraca Saldo, Laba/Rugi, dan Utang/Piutang versi lama. Tidak sesuai `Menu.md`. |
| Laporan lama | `Jurnal`, `BukuBesar`, `NeracaSaldo`, `LabaRugi`, `UtangPiutang`, `RekapTransaksi`, dan `RekapJualBeli` membaca tabel yang sudah tidak ada, sehingga tidak dapat dipakai. Folder `RekapStok` tidak ada walaupun menunya ada. |
| Rekap Member | Membaca tabel yang masih ada, tetapi tidak tercantum lagi di `Menu.md`. |
| Data transaksi | Sudah lengkap untuk 7 laporan: rincian penjualan menyimpan harga pokok saat transaksi, retur terhubung ke transaksi asal, dan setiap uang masuk atau keluar tercatat per kas. |
| Tampilan acuan | Log Aktivitas sudah memiliki tombol Periode, grafik, rincian dalam modal dengan infinite scroll, serta export Excel dan CSV. |

## Halaman dan Kolom Tabel

Setiap halaman berisi tombol **Periode** di kanan atas, kartu ringkasan, grafik, lalu tabel dengan baris total. Baris tabel adalah nama bulan (Tahunan) atau tanggal (Bulanan).

| No | Halaman | Kolom tabel | Grafik | Isi modal saat baris diklik |
| --- | --- | --- | --- | --- |
| 1 | `RekapBiayaOperasional` | Periode, Transaksi, Jumlah Biaya, Dibayar, Belum Dibayar | Jumlah biaya | Transaksi operasional |
| 2 | `RekapPembelian` | Periode, Transaksi, Pembelian, Retur, Pembelian Bersih, PPN | Pembelian dan retur | Pembelian dan retur pembelian |
| 3 | `RekapPenjualan` | Periode, Transaksi, Penjualan, Retur, Penjualan Bersih, PPN | Penjualan dan retur | Penjualan dan retur penjualan |
| 4 | `LaporanKas` | Periode, Saldo Awal, Masuk, Keluar, Saldo Akhir | Masuk dan keluar | Catatan kas: waktu, kode, kategori, keterangan, masuk, keluar |
| 5 | `LaporanEstimasiLaba` | Periode, Penjualan Bersih, Harga Pokok, Estimasi Laba, Margin (%) | Estimasi laba | Barang terjual: kode, barang, qty, harga jual, harga pokok, laba |
| 6 | `LaporanLabaRugi` | Periode, Penjualan Bersih, Harga Pokok, Laba Kotor, Biaya Operasional, Laba/Rugi | Laba/rugi | Transaksi pembentuk laba: penjualan, retur, dan biaya operasional |
| 7 | `LaporanUtangPiutang` | Periode, Utang Baru, Sisa Utang, Piutang Baru, Sisa Piutang | Sisa utang dan sisa piutang | Transaksi belum lunas: kode, supplier/member, jumlah, dibayar, sisa, jatuh tempo |

## Keputusan yang Diperlukan

### Perhitungan

| No | Pertanyaan | Saran |
| --- | --- | --- |
| N1 | Retur dihitung pada periode mana? | Pada tanggal retur, bukan tanggal transaksi asal. Laporan bulan lalu tidak berubah karena retur bulan ini. |
| N2 | Apakah PPN termasuk pendapatan dan laba? | Tidak. PPN ditampilkan pada rekap, tetapi dikeluarkan dari Estimasi Laba dan Laba/Rugi. Kolom Penjualan dan Pembelian pada rekap memuat PPN, sama dengan total nota. |
| N3 | Harga pokok memakai angka yang mana? | Salinan harga pokok pada rincian saat transaksi. Perubahan harga beli di kemudian hari tidak mengubah laporan lama. |
| N4 | Bagaimana retur penjualan dengan kondisi Rusak? | Pendapatan berkurang, tetapi harga pokok tidak dikembalikan karena barang tidak masuk stok. Kerugiannya langsung terlihat pada laba. |
| N5 | Kapan biaya operasional diakui pada Laba/Rugi? | Pada tanggal transaksi, walaupun belum dibayar. Penjualan piutang diperlakukan sama. |
| N6 | Apakah biaya transfer mutasi dan selisih stok opname masuk Laba/Rugi? | Belum, karena rumus Anda hanya penjualan, harga pokok, dan biaya operasional. Nilainya ditampilkan sebagai catatan di bawah tabel agar tidak terlewat. |
| N7 | Retur pembelian dengan nilai berbeda dari harga pokok? | Tidak masuk Laba/Rugi, hanya mengurangi Rekap Pembelian. |
| N8 | Laporan Kas memakai tanggal apa? | Tanggal pembayaran, yaitu saat uang benar-benar masuk atau keluar. |
| N9 | Bagaimana memilih kas? | Pilihan kas ada pada modal Periode dengan bawaan Semua Kas. Pada Semua Kas, mutasi antarkas tidak dihitung sebagai masuk atau keluar karena uangnya hanya berpindah; biaya transfer tetap dihitung keluar. |
| N10 | Arti Sisa Utang dan Sisa Piutang per periode? | Sisa saat ini dari transaksi yang dibuat pada periode tersebut, sehingga langsung cocok dengan status transaksi. Bukan posisi utang pada akhir bulan itu. |
| N11 | Apakah utang biaya operasional ikut ditampilkan? | Instruksi hanya menyebut penjualan dan pembelian. Saran: tidak dimasukkan; sisanya sudah terlihat pada Rekap Biaya Operasional. |

### Tampilan, Izin, dan File Lama

| No | Pertanyaan | Saran |
| --- | --- | --- |
| N12 | Apakah periode tanpa transaksi ditampilkan? | Ya, dengan nilai 0, termasuk bulan yang belum terjadi. Sama seperti Log Aktivitas. |
| N13 | Bagaimana export transaksi dari modal? | Excel sampai 5.000 baris, selebihnya CSV. Sama seperti Log Aktivitas dan tidak dicatat di log. |
| N14 | Izin akses? | Satu izin per laporan, 7 izin. Tiga memakai kode yang ada: `Rekap Biaya Operasional`, `Laporan Laba Rugi`, `Daftar Utang Piutang`. Empat baru: `Rekap Pembelian`, `Rekap Penjualan`, `Laporan Kas`, `Laporan Estimasi Laba`. Level akses yang kini memiliki izin laporan lama yang setara ikut mendapat izin baru. |
| N15 | Siapa yang dapat melihat harga pokok dan laba? | Cukup izin laporannya. Level akses yang tidak boleh melihat harga pokok jangan diberi izin Estimasi Laba dan Laba/Rugi; hal ini ditulis pada keterangan izinnya. |
| N16 | Izin yang tidak dipakai lagi? | Hapus dari `feature_role.json` dan database: Rekap Member, Rekap Stok Barang, Rekap Penjualan Pembelian, empat izin Jurnal, Buku Besar, Neraca Saldo, dan Bayar Utang Piutang. Database dicadangkan lebih dulu. |
| N17 | Folder baru? | Izinkan 7 folder sesuai nama halaman di atas, ditambah `_Page/Laporan` untuk kode bersama. Tanpa kode bersama, periode, grafik, modal, dan export harus ditulis 7 kali. |
| N18 | Folder lama yang dihapus beserta routingnya? | `RekapTransaksi`, `RekapJualBeli`, `RekapAnggota`, `UtangPiutang`, `Jurnal`, `BukuBesar`, `NeracaSaldo`, `LabaRugi`, `Pembayaran`, `TransaksiJualBeli`, dan `CetakInvoice`. Tiga yang terakhir adalah transaksi versi lama yang sudah digantikan. |
| N19 | `AkunPerkiraan`? | Dibiarkan dulu. Halamannya tidak ada di menu dan tidak dipakai 7 laporan ini, tetapi datanya masih ada. |

## Saran Tambahan

| No | Saran | Manfaat |
| --- | --- | --- |
| J1 | Tautan dari modal ke halaman detail transaksi, jika user memiliki izinnya. | Angka laporan mudah ditelusuri. |
| J2 | Export tabel rekap per periode, selain export transaksi di modal. | Ringkasan setahun dapat langsung dikirim atau dicetak dari Excel. |
| J3 | Tanda jatuh tempo lewat pada modal Utang/Piutang. | Tagihan yang terlambat langsung terlihat. |

## Tahapan

1. **Fondasi dan menu:** izin, menu sesuai `Menu.md`, routing, kode bersama (periode, grafik, tabel, modal, export), dan Rekapitulasi Biaya Operasional sebagai halaman pertama. File lama dihapus jika N18 disetujui. Menu laporan yang belum jadi baru ditampilkan setelah halamannya selesai.
2. **Rekapitulasi Pembelian dan Penjualan**, termasuk retur.
3. **Laporan Kas** per kas dan semua kas.
4. **Estimasi Laba dan Laba/Rugi**.
5. **Utang/Piutang**.
6. **Evaluasi:** total laporan dicocokkan dengan halaman transaksi, Dashboard, dan jumlah kas; uji pergantian bulan dan tahun sesuai zona waktu; uji data besar, izin, serta tampilan desktop dan HP.

## Hasil Evaluasi (Tahap 6)

- Dua user membuat transaksi acak bersamaan lewat form aplikasi: pembelian, penjualan tunai dan utang, retur, pembayaran, edit, hapus, operasional, mutasi, saldo awal, dan stok opname. Ketujuh laporan sama persis dengan hitungan ulang dari data mentah.
- Saldo Laporan Kas sama dengan halaman Kas. Rekapitulasi Pembelian dan Penjualan sama dengan Dashboard.
- Pergantian bulan dan tahun benar pada zona Asia/Jakarta, Asia/Jayapura, Asia/Kolkata, America/New_York, dan UTC.
- Dengan 170.532 transaksi, tabel rekap tampil kurang dari 1 detik dan export rincian setahun paling lama sekitar 6 detik. Index tambahan tidak diperlukan.
- Akses tanpa login, tanpa izin, dan tanpa token CSRF ditolak pada seluruh laporan.
- Perbaikan: jarak antara judul dan tombol Periode pada layar HP.

## Catatan

- Struktur tabel tidak perlu diubah dan tidak ada dependensi baru.
- Waktu tersimpan dalam UTC, sehingga pengelompokan bulan dan tanggal memakai zona waktu aplikasi.
- Jika uji data besar menunjukkan query lambat, tambahan index akan diajukan terlebih dahulu.
- Pengujian dilakukan pada salinan aplikasi dan database sementara.
