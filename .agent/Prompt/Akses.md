# Akses
Lakukan perbaikan dan penyesuaian pada 4 fitur berikut ini yang masih menggunakan pola coding lama :
1. Akses Fitur  : `_Page\AksesFitur`
2. Akses Entitas: `_Page\AksesEntitas`
3. Akses        : `_Page\Akses`
4. My Profile   : `_Page\MyProfile`

## Penjelasan Masing-masing Fitur
1. Akses Fitur  : Berfungsi mengelola kode fitur aplikasi pada tabel `akses_fitur`
2. Akses Entitas: Berfungsi mengelola entitas akses atau level akses pada tabel `akses_entitas` serta default fitur yang diijinkan `akses_referensi`.
3. Akses        : Mengelola akun akses pengguna pada tabel `akses` serta ijin akses yang dimilikinya `akses_ijin` 
4. My Profile   : Menampilkan informasi/profile pengguna yang pada sat itu login (sesuai sesi login)

## Persiapan
- Pastikan anda memahami aturan penulisan code `.agentrules`
- Menyesuaikan tampilan setiap fitur berdasarkan standar yang berlaku
- Menyesuaikan script PHP yang kompetable.
- Menyesuaikan jquery/javascript yang lebih fleksibel, efektif dan efisien.

## Instruksi tambahan
Pada halaman My Profile, buat card  Izin Akses menjadi scrollable sehingga ketinggian card dapat diseimbangkan dengan card profile.

# Perbaikan lanjutan
- Pada form Tambah dan Edit Akses Fitur, Form Kategori buat dalam select2 (Pastikan dependensi terinstal).
- Pada Hapus dan Detail Fitur, gunakan tampilan modal detail seperti pada pola fitur `_Page\Anggota\FormDetailAnggota.php`
- Pada halaman detail, tambah dan edit level akses, bungkus Fitur Bawaan dalam sebuah komponen scrollable.
- Pada Modal Hapus Level akses, gunakan tampilan dengan pola seperti pada `_Page\Anggota\FormDetailAnggota.php`
- Pada Modal Hapus dan Detail Akun, gunakan tampilan dengan pola seperti pada `_Page\Anggota\FormDetailAnggota.php`
- Pada Modal Izin Akses, Bungkus tabel kategori fitur dalam komponen scrollable
- Catat aturan style tersebut pada `.agent\Style` 
