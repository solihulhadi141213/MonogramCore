# Notifikasi
Merupakan fitur untuk menampilkan pemberitahuan kepada user pada bell di pojok kiri atas.

## Persiapan
- Buat ijin akses pada `_Database\feature_role.json` dan masukan ke database lokal.
- Pastikan anda telah memahami struktur tabel pada `_Database\Schema.sql`

## Jenis Notifikasi
- Barang hampir habis (stok kurang dari sama dengan stok minimum)
- Barang hampir expired (Waktu sekarang lebih dari sama dengan `reminder_date`)
- Utang Piutang jatuh tempo (Tanggal sekarang lebih dari sama dengan `tanggal_peringatan`)
- Peringatan belum punya record kas `kas`
- Peringatan belum punya record pada `setting_general`.
- Peringatan belum punya record pada setting google yang aktif `setting_google`.
- Peringatan belum punya record pada `setting_email_gateway`

## Cara notifikasi ditampilkan
- Sistem menghitung jumlah masing-masing notifikasi ketika halaman reload pertama kali dan tiap 5 detik sekali
- Ketika ada notifikasi, bel memiliki titik merah berkedip.
- Ketika di click sistem menampilkan daftar pemberitahuan dan keterangannyaa.
- Notifikasi tidak menampilkan data mana yang perlu tindakan, namun hanya menampilkan jumlahnya.
- Ketika di click sistem akan mengarahkan ke fitur yang dimaksud

## Instrukti tambahan
- Anda boleh menyarankan notifikasi lain yang diperlukan.

## Pertanyaan
- Misalnya terdapat 3 item barang yang hampir habis, ketika di click apakah bisa mengarah ke fitur brang dan menampilkan daftar 3 item tersebut?
- Begitu juga dengan yang lainnya.

# Jawaban Atas Keputuha
N1 : Ya, Kanan Atas
N2 : Ya, setuju
N3 : Ya, setuju
N4 : Ya, setuju
N5 : Ya, setuju
N6 : Ya, setuju
N7 : Ya, setuju
N8 : Ya, setuju
T1 : Ya, setuju
T2 : Ya, setuju

# Tahapan
- Hapus akun perkiraan
- Lanjutkan ke pengerjaan fitur Notifikasi

# Status
Selesai dikerjakan dan diuji pada MySQL 8.4 dan MariaDB 11.4. Ringkasan cara kerja ada di `README.md` bagian Notifikasi.
