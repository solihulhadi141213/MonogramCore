# Setting Google (Kredensial Google)
Merupfitur untuk mengelola kredensial google untuk digunakan sebagai parameter login dengan google pada halaman login.

## Persiapan 
- Perbaharui struktur database `_Database\Schema.sql` agar sesuai dengan database lokal saya.
- Perbaharui ijin akses `_Database\feature_role.json` untuk fitur ini.

## Halaman Utama
- Tombol Filter
- Tombol Tambah
- Card Data Tabel Kredensial Google
- Pagging

## Aturan
Hanya boleh ada 1 kredensial yang aktif.

## Tabel Kredensial Google
Menampilkan kolom :
- No
- Nama Pengaturan
- Client ID
- Status 
- Opsi : Detail, Edit, Delete
Jumlah karakter maksimal 30 dan potong serta tambahkan titik tiga.

## Tambah Kredensial Google
Menampilkan form berikut :
- Nama Pengaturan
- Client ID
- Client Secret (Tampilkan karakter asli)
- Status
Jika status aktif (1) maka pengaturan lain jadi tidak aktif.
- Enkripsi "Client Secret" seperti pada email gateway.

## Edit
- Sama seperti tambah
- Client Secret (Jika diisi berarti diubah) 

## Hapus
Pengaturan aktif masih boleh di hapus.

## Detail
Pada `Client Secret` terdapat icon mata untuk menampilkan karakter asli.
- Menggunakan ukuran modal modal-lg

## Penyesuaian Fitur Login
- Buat tombol login dengan google di bawah tombol login
- Buat proses login dengan google.

Status: **selesai**.
