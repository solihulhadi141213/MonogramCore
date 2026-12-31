# Mutasii Kas
Merupakan fitur untuk mencatat transaksi mutasi kas, yang berfungsi memindahkan nominal uang dari kas 1 ke kas lainnya.

## Persiapan
- Pelajari struktur tabel pada database terbaru
- Pelajari aturan ijin akses `_Database\feature_role.json`

## Cara Kerja
- User menambah mutas, sistem menampilkan modal form tambah transaksi mutasi
- User mengisi form tanggal dan Jam (Default tanggal dan jam sekarang)
- User memilih select option kas asal
  - Sistem menampilkan detail kas berikut jumlah kas
- User memilih select option kas tujuan
  - Sistem menampilkan detail kas berikut jumlah kas
- User mengisi nominal
- User memilih metode pembayaran sesuai enum pada kolom `metode` tabel `transaksi_pembayaran`
- User mengisi biaya transfer (jika ada)
- User click simpan
- Sistem melakukan validasi apakah jumlah kas asal tidak kurang dari nominal yang dikirim.
- Sistem akan membuat record pada tabel `transaksi`
  - Atribut `kode_transaksi` generate otomatis oleh sistem dengan perfix (MUT-{kode})
  - Atribut `kategori_transaksi` terisi dengan nilai "Mitasi Kas"
  - Atribut `datetime_transaksi` sesuai tanggal dan jam yang diisi user kemudian di UTC kan
  - Atribut `jumlah` terisi sesuai nominal
  - Atribut `pembayaran` terisi sesuai nominal
  - Atribut `selisih` terisi 0
  - Atribut `cash` terisi 0
  - Atribut `kembalian` terisi 0
  - Atribut status otomatis "Lunas"
  - Atribut Metadata menyesuaikan
- Sistem akan membuat record pada tabel `transaksi_pembayaran`
  - Atribut `metode` sesuai yang dipilih
  - Atribut `nominal` sesuai yang diisi
  - Metadata menyesuaikan.
- Sistem akan membuat recored pada tabel `transaksi_kas`
  - Rercord Ke 1 : 
    - `id_kas` : Sesuai Kas Asal
    - `arah_kas` : Bernilai "Keluar"
    - `nominal` : Sesuai Form
    - `keterangan` : Kosong
  - Record ke 2
    - `id_kas` : Sesuai Kas Tujuan
    - `arah_kas` : Bernilai "Masuk"
    - `nominal` : Sesuai Form
    - `keterangan` : Kosong
  - Record ke 3 (Hanya jika ada biaya Transfer)
    - `id_kas` : Sesuai Kas Asal
    - `arah_kas` : Bernilai "Keluar"
    - `nominal` : Sesuai Form
    - `keterangan` : Bernilai "Biaya Transfer"

## Dari mana jumlah kas?
- Jumlah kas diperoleh dari tabel `transaksi_kas`
- Menghitung jumlah kas dengan arah masuk
- Menghitung jumlah kas dengan arah keluar
- Mengurangi jumlah arah masuk dengan arah keluar.

## Halaman Utama
- Tombol Export
- Tombol Filter
- Tombol Tambah
- Card Data Table
- Pagging

## Tabel
Kolom yang ditampilkan terdiri dari :
- No
- Kode (Dapat Di click Menampilkan detail transaksi)
- Tanggal (dd/mm/YYYY H:i T)
- Kas Asal
- kas Tujuan
- Nominal (Format Rp)
- Biaya (Format Rp)
- Metode (Badge)

## Detail
Modal detail menampilkan beberapa segment
1. Detail Informasi Transaksi
2. Detail informasi Transaksi kas
3. Detail Informasi Pembayaran
4. Metadata
Terdapat tombol cetak, untuk export data transaksi mutasi ke PDF
- Terdapat header dengan logo, nama perusahaan dan kontak
- menampilkan detail transaksi mutasi

## Edit
- Mengubah data transaksi mutasi akan mengubah tabel `transaksi`, `transaksi_kas` dan `transaksi_pembayaran`
- Mengubah transaksi ini memerlukan ijin khusus.

## Hapus
- Menghapus data trasnaski mutasi akan menghapus data pada tabel lain secara berantai.
- Berikan peringatan yang mana menghapus mungkin akan menyebabkan kas tidak valid hingga berubah minus

## Instrukti lain
- Anda boleh memperbaharui struktur database pada `_Database\Schema.sql` dan database lokal `monogram`
- Anda boleh memperbaharui `_Database\feature_role.json`

# Rencana Pengembangan

Status: **disetujui**. Tahap 1 sampai 5 selesai. T2 (buku kas) dibuat bersama fitur laporan. Keputusan akhir ada pada bagian Jawaban Atas Pertimbangan.

## 1. Kondisi saat ini
- Tabel `transaksi`, `transaksi_kas`, dan `transaksi_pembayaran` di database sudah mendukung mutasi. Kategori `Mutasi Kas` sudah tersedia, dan menghapus transaksi otomatis menghapus catatan kas serta pembayarannya.
- Sudah ada 2 data kas, tetapi `transaksi_kas` masih kosong, sehingga jumlah semua kas adalah 0.
- `_Database/Schema.sql` tertinggal dari database pada `transaksi`, `transaksi_kas`, `transaksi_pembayaran`, `transaksi_rincian`, dan tabel baru `transaksi_rincian_operasional`.
- Izin mutasi kas belum ada. Menu Mutasi sudah mengarah ke `index.php?Page=MutasiKas`, tetapi halamannya belum dibuat.
- Menghapus data Kas ikut menghapus catatan `transaksi_kas` miliknya, sehingga mutasi kehilangan kas asal atau tujuannya.

## 2. Keputusan yang diperlukan

### Penting: saldo awal
| Kode | Pertanyaan | Saran |
| --- | --- | --- |
| M1 | Semua kas masih 0 dan belum ada fitur pemasukan, sehingga setiap mutasi akan ditolak. Bagaimana saldo awal dicatat? | Checkbox **Saldo Awal** pada form tambah mutasi. Jika dicentang, form hanya meminta kas tujuan yang belum memiliki catatan `transaksi_kas`. Dicatat sebagai `transaksi` berkategori `Saldo Awal` dan satu `transaksi_kas` arah Masuk, serta tampil pada tabel mutasi. |

### Aturan mutasi
| Kode | Pertanyaan | Saran |
| --- | --- | --- |
| M2 | Jumlah kas asal dibandingkan dengan apa? | Nominal **ditambah biaya transfer**, karena biaya juga keluar dari kas asal. |
| M3 | Apakah kas asal boleh sama dengan kas tujuan? | Tidak. |
| M4 | Bentuk `MUT-{kode}`. | `MUT-` diikuti tanggal lokal dan 5 karakter acak, contoh `MUT-20270101-A7K2M`. `kode_transaksi` diberi atribut unik. |
| M5 | Apakah tanggal boleh di masa depan? | Tidak. Tanggal lampau boleh. Jumlah kas yang diperiksa adalah jumlah saat ini, bukan jumlah pada tanggal tersebut. |
| M6 | Apakah biaya transfer masuk ke `jumlah` dan pembayaran? | Tidak, sesuai dokumen. Biaya hanya dicatat pada `transaksi_kas` dan belum terhitung sebagai Biaya Operasional. |
| M7 | Pengecekan saat edit. | Ditolak jika kas asal tidak cukup setelah perubahan. Jika kas lain menjadi minus, misalnya kas tujuan yang lama, data tidak disimpan sebelum pengguna menyetujui peringatannya. |
| M8 | Pengecekan saat hapus. | Sesuai dokumen, tetap boleh. Peringatan menampilkan jumlah setiap kas sesudah dihapus dan menandai yang menjadi minus. |

### Database dan izin
| Kode | Pertanyaan | Saran |
| --- | --- | --- |
| M9 | Izin yang dibutuhkan. | `Daftar`, `Detail`, `Tambah`, `Edit`, `Hapus`, dan `Export Mutasi Kas`, diberikan ke Admin. Cetak PDF memakai izin Detail. Saldo awal memakai izin baru `Saldo Awal Kas`. |
| M10 | Hapus data Kas yang sudah dipakai. | Ditolak. Relasi `transaksi_kas` ke `kas` diubah agar database juga menolaknya. |
| M11 | `transaksi` belum mencatat waktu perubahan. | Tambah kolom `UpdateAt`, dipakai pada segmen Metadata. |
| M12 | `transaksi_kas.keterangan` wajib diisi, padahal keterangan mutasi kosong. | Diubah menjadi boleh kosong (NULL). |
| M13 | `Schema.sql` tertinggal dari database. | Kelima tabel transaksi disamakan dengan database. |

### Fitur tambahan (opsional)
| Kode | Fitur | Saran |
| --- | --- | --- |
| T1 | Kolom Jumlah pada tabel Kas dan detail Kas. | Dibuat, karena perhitungannya sudah tersedia. Hanya tampil untuk pengguna dengan izin baru `Lihat Saldo Kas`. |
| T2 | Riwayat keluar masuk per kas (buku kas). | Ditunda, dibuat pada fitur laporan. |

## 3. Tahapan

### Tahap 1 - Fondasi
- Perubahan database dan `Schema.sql` (M1, M4, M10 sampai M13) serta izin (M9 dan T1).
- Fungsi bersama untuk menghitung jumlah kas. Data kas dikunci selama proses simpan agar dua mutasi bersamaan tidak melebihi jumlah kas.
- Penolakan hapus Kas yang sudah dipakai (M10).
- Kolom Jumlah pada tabel dan detail Kas (T1).

### Tahap 2 - Halaman, tambah, dan detail
- Tabel: No, Kode (klik untuk detail), Tanggal, Kas Asal, Kas Tujuan, Nominal, Biaya, Metode, dan Opsi untuk detail, edit, dan hapus.
- Filter: kode, kas, metode, dan rentang tanggal lokal.
- Form tambah: tanggal dan jam terisi waktu sekarang, kas asal dan tujuan beserta jumlahnya, nominal, metode dari kolom `metode`, dan biaya transfer. Data tersimpan ke tiga tabel dalam satu proses.
- Checkbox Saldo Awal pada form tambah (M1), hanya tampil untuk pengguna dengan izin `Saldo Awal Kas`.
- Detail dengan empat segmen: transaksi, kas, pembayaran, dan metadata.

### Tahap 3 - Edit dan hapus
- Edit memperbarui ketiga tabel dalam satu proses (M7).
- Hapus dengan peringatan jumlah kas (M8).

### Tahap 4 - Export dan cetak
- Export Excel sesuai filter.
- Cetak PDF satu mutasi: logo, nama perusahaan, kontak, dan detail transaksi.

### Tahap 5 - Evaluasi
- Uji alur lengkap, dua akun yang memakai kas yang sama bersamaan, izin, zona waktu, serta tampilan desktop dan ponsel.

## 4. Catatan
- Pada dokumen tertulis "Mitasi Kas". Nilai yang disimpan adalah `Mutasi Kas`, sesuai pilihan pada database.
- Nominal memakai rupiah bulat tanpa desimal.
- Modul Pembayaran dan Utang Piutang yang lama memakai struktur `transaksi_pembayaran` sebelumnya, sehingga belum dapat digunakan. Dibuat ulang bersama rancangan transaksi.

# Jawaban Atas Pertimbangan
M1 : Ya Tambahkan checkbox pada form tambah transaksi mutasi, yang menyatakan saldo awal. Sehingga form hanya akan meminta id kas tujuan yang belum memiliki record.
M2 : Ya, Setuju
M3 : Ya Setuju
M4 : Ya, Setuju
M5 : Ya, setuju aturan anda
M6 : Ya, biaya transfer tidak masuk ke pembayaran
M7 : Ya, setuju
M8 : Ya, setuju
M9 : Ya, Setuju
M10 : Ya, Perbaharui relasi
M11 : Ya, Tambah Kolomnya
M12 : Ya, Ubah boleh Null
M13 : Ya, samakan dulu lalu ubah
T1 : Ya setuju
T2 : Ya, jangan dulu. Nanti kita buat pada fitur laporan