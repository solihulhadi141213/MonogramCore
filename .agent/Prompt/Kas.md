# Kas
Merupakan fitur untuk mengelola kas yang digunakan oleh perusahaan.

## Persiapan
- Buat menu kas sesuai `.agent\Prompt\Menu.md`
- Pastikan pelajari struktur tabel baru `_Database\Schema.sql`
- Pastikan ijin akses fitur terdaftar pada `_Database\feature_role.json`

## Gambaran Umum
- Pada halaman utama terdapat :
  - Tombol Filter
  - Tombol Tambah Kas
  - Card Tabel Kas
  - Pagging

## Tambah dan Edit
Pada form bank, gunakan select2 yang menampilkan data bank secara distinct. Namun, user masih bisa menambah bank baru.

## Tabel Kas
Tabel kas menampilkan kolom berikut :
- No
- Nama Kas : Di click menampilkan detail kas
- Nama Bank
- Rekening
- Opsi
  - Detail
  - Edit
  - Hapus

## Export
- Membutuhkan ijin khusus
- Menampilkan semua kolom kas
- Export ke file excel

## Aturan
- Nomor rekening disensor.
- Hanya pada detail kas dan edit kas rekening ditampilkan.

## Post Development
- Tambahkan ijin akses fitur kas ke database
- Apabila ada alur konsisten yang esensial, catat pada SKILL.md