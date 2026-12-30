# Lupa Password
Fitur lupa password digunkan untuk memulihkan password pengguna jika lupa.

## Persiapan
Pelajasri struktur tabel terbaru `_Database\Schema.sql`

## Alur Kerja
- User click lupa password
- Masuk ke halaman lupa password
- User memasukan email
- Click Submit
- Sistem memproses email, memvalidasi dan mengirimkan tautan melalui email.
- User membuka inbox
- user click tautan yang tersedia
- User diarahkan pada halaman reset password
- Sistem menampilkan form untuk mengisi password baru dan ulangi password
- User mengisi password baru
- Sistem memperbaharuinya pada database

## Syarat & Ketentuan
- Pengaturan email gateway harus sudah terisi dan memiliki pengaturan yang aktif.
- Pengaturan umum `setting_general` harus sudah memiliki record untuk mendapatkan nilai `base_url` sehingga url yang dikirim ke email user lengkap ({{base_url}}/Login.php?Page=xxxxxx)

## Antarmuka
- Gunakan antarmuka yang mirip dengan halaman login.
- Sediakan tombol untuk kembali ke halaman login.