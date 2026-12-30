# Pengaturan Email Gateway
Fitur setting email gateway digunakan untuk mengatur parameter koneksi ke email gateway agar aplikasi dapat mengirimkan email.
Fitur ini ditulis di `_Page\SettingService`

## Persiapan
- Setidaknya anda harus memahami aturan antar muka yang ditulis di `.agent`
- Pelajari struktur tabel terbaru `_Database\Schema.sql`
- Cari dan pelajari fitur/script yang akan terpengaruh oleh perubahan fitur setting email gateway ini.
- Tambahkan/sesuaikan aturan ijin akses email gateway pada `_Database\feature_role.json`

## Ketentuan Fitur
- Password email harus mampu di enkripsi dan di deksipsi 
- Kunci enkripsi disimpan pada `.env` oleh sebab itu lakukan penyesuaian pada `install.php`
- Pada halaman fitur setting email gateway user dengan ijin akses tertentu dapat melihat dan mengubah password email.
- Pengaturan email gateway hanya boleh memiliki 1 profile pengaturan yang aktif.
- Hanya data pengaturan yang aktif yang akan digunakan untuk proses pengiriiman pesan.

## Cara Kerja
- Halaman Setting Email gateway menampilkan tabel data pengaturan.
- Terdapat tombol pagging, tombol filter dan tombol tambah pengaturan seperti biasa.
- Pada masing-masing data profile pengaturan terdapat tombol opsi yang berisikan detail, edit dan delete.

## Post Proses
- Setelah fitur selesai dibuat, lakukan pengujian
- Catat alur kerja anda pada `.agent\Skill\SKILL.md`
- Lakukan penyesuaian mapping pada `.agent\Skill\Mapping.md` jika diperlukan.
- Apabila ada terobosan baru mengenai tampilan, dokumentasikan pada `.agent\Style`

## Parameter Email Gateway Untuk Pengujian
Parameter berikut sengaja disediakan untuk pengujian, kredensial akan segera di hapus/diubah dikemudian hari agar tidak disalahgunakan.
- Email                 : `admin@mailer.sapaelsyifa.site`
- Password              : `Dhiforester141213*#`
- URL Provider          : `smtp.hostinger.com`
- Port                  : `465`
- Nama Pengirim         : `Admin Monograp`
- URL Service           : `https://mailer.sapaelsyifa.site/index.php`
- Email tujuan pengujian: `dhiforester@gmail.com`
- Nama tujuan           : `Solihul Hadi`
