# Dokumentasi
Merupakan fitur untuk mengelola dokumentasi (Petunjuk penggunaan aplikasi) oleh admin aplikasi.

## Persiapan
- Fitur ini tidak menggunakan Database
- Perlu ijin akses untuk halaman ini seperti fitur lainnya.
- Fitur di tulis di `_Page/Dokumentasi/`
- Memerlukan pustaka "Quil" untuk text editor. 
- Fitur ini menggunakan file json statis yang akan ditulis pada `_Page/Dokumentasi/IndexDokumentasi.json`
- Struktur JSON :
```
{
  "id" : "123121212",
  "Judul" : "Cara Login",
  "Kategori" : "Akses",
  "Deskripsi" : "Memberikan petunjuk cara melakukan login pertama kali",
  "CreateAt" : "2027-01-01 00:00:00 UTC",
  "CreatBy" : "Solihul Hadi",
  "UpdateAt" : "2027-01-01 00:00:00 UTC",
  "Content" : [
    {
      "order" : 1,
      "htmlContent" : "Login dapat dilakukan dengan cara <b>Berikut:</b>"
    },
    {
      "order" : 2,
      "htmlContent" : "<ul><li></li></ul>"
    }
  ]
}
```
**Keterangan Parameter :**
- id           : ID unik konten (Validasi duplikat)
- Judul        : Judul Konten (Validasi duplikat)
- Kategori     : Kategori konten
- Deskripsi    : Gambaran singkat mengenai dokumentasi
- CreateAt     : Tanggal, jam dan timezone
- CreatBy      : Nama User yang membuat
- Content.order: Urutan
- htmlContent  : Isi konten (Berupa script html)

## Halaman Utama
- Terdapat tombol filter
- Terdapat tombol tambah
- Terdapat Data Card
- Pagging

## Tambah Dokumentasi
- Sistem menampilkan modal form tambah dokumentasi :
  - Judul (Input text)
  - Kategori (select2)
  - Author (Input text) default terisi otomatis
  - Tanggal (terisi otomatis)
  - Jam (terisi otomatis)
  - Deskripsi (textarea)
- User click simpan
- Sistem membuat data dokumentasi baru
- Sistem menampilkan halaman form kelola Isi konten dokumentasi :
  - Menampilkan Judul, kategori, tanggal dan author yang dapat di click 2x untuk mengubahnya.
  - Terdapat tombol tambah konten untuk menambah baris konten.
  - Terdapat baris paragraf isi konten yang sudah ada.
  - Terdapat tombol opsi dropdown (Edit, Hapus, Pindah Ke Atas, Pindah Ke Bawah) pada masing-masing konten.
- Terdapat tombol kembali : Sejajar dengan judul (btn-floating)

## Tabel Data Dokumentasi
Tabel menampilkan kolom :
- No
- Kategori
- Judul : Di click menampilkan modal detail
- Tanggl (dd/mm/YYYY)
- Opsi : Detail, Edit, Hapus
Batasi jumlah karakter sampai 30. Jika lebih potong dan tambahkan titik tiga (...)

## Modal Detail
- Modal detail muncul saat user click judul atau opsi detail.
- Detail menampilkan judul, kategori, deskripsi, Author, tanggal dibuat, tanggal update.
- Terdapat tombol lihat selengkapnya, yang akan menampilkan kelola konten dokumentasi.

## Modal Edit
- Hanya mengubah data utama konten dokumentasi.
  - Judul
  - Kategori
  - Deskripsi
  - Author
  - Tanggal
  - Jam

## Modal Hapus
- Menampilkan preview detail
- Menampilkan konfirmasi hapus

## Kelola Isi Konten Dokumentasi
Pada halaman kelola konten dokumentasi terdapat beberapa komponen.
- Judu konten ditampilkan di card header (titele card) sebelah kiri.
- Kategori ditampilkan di bawah judul dengan text kecil abu.
- Author di card header sebelah kanan
- Datetime Create di bawah author 
- Deskripsi di dalam card body, tercetak miring gaya caption.
- Terdapat tombol tambah konten dengan style : 
  - garis pinggir biru muda putus-putus.
  - Tanda plus di tengah
  - Tulisan "Tambah Konten" di bawah icun plus.
  - lebar penuh 100%
  - Ketika di click akan menampilkan modal berisi form text editor quil.
- Baris isi konten HTML dipisahkan dengan garis <hr> di bawahnya.
- Saat disorot (hover) menampilkan tombol opsi (Edit, Hapus, Pindah Ke Atas, Pindah Ke Bawah)
  - Saat memilih edit akan menampilkan modal edit isi konten dengan text editor quil
  - Saat memilih hapus akan menampilkan modal konfirmasi hapus seperti biasa.
  - Saat memilih pindah ke atas/kebawah, langsung pindah

### Cara mengubah judul, kategori, author, datetime create dan deskripsi.
- Click 2 kali pada judul, akan menampilkan modal untuk mengubah judul.
- Click2 kali pada kategri, akan menampilkan modal untuk mengubah kategori.
- Begitu seterusnya sampai deskripsi.

# Jawaban atas keputusan :
- Abaikan fitur `help`.
- Tidak boleh ada gambar pada konten
- Masukan JSON dalam GIT sebagai bagian dari aplikasi.

# Instruksi Tambahan :
Baca `.agentrules` sebelum melakukan pengembangan selanjutnya