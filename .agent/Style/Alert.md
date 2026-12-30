# Penggunaan Alert
Komponen alert digunakan untuk memberikan keterangan kepada user atas proses atau penjelasan fitur tertentu.

## Jenis Alert Dan Penggunaannya
1. `alert-danger` : Hanya digunakan pada proses atau fitur yang bersifat kritis dan sangat penting.
2. `alert-warning`: Digunakan untuk menyampaikan redaksi peringatan pada user, namun proses masih bisa dilanjutkan.
3. `alert-success`: Digunakan untuk hasil berhasil yang perlu tetap terlihat di halaman atau form.
4. `alert-info`   : Digunakan untuk memberi tahu user tentang sebuah fitur.
5. `alert-primary`: Digunakan untuk memberi tahu user atas bagian tertentu pada aplikasi adalah fitur utama yang biasa digunakan.

Alert warning pada stylesheet utama menggunakan teks putih dengan latar dan border `#FE8800`.

## Alert di Halaman Utama
Tidak semua halaman utama sebuah fitur disertai tampilan alert. Komponen tersebut hanya muncul apabila sistem hendak memberi tahu sebuah data bermasalah atau perlu tindak lanjut pengguna. Alert tersebut ditampilkan sebagai berikut :
```
<div class="alert alert-warning alert-dismissible fade show mb-3" role="alert">
    <small>
        Anda memiliki <b>2 record </b> data yang perlu dilengkapi! Silahkan filter data berdasarkan status, kemudian lengkapi.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </small>
</div>
```
**Keterangan :**
- Jenis alert disesuaikan dengan tingkat urgensi pemberitahuan.
- Gunakan Jquery/Javascript untuk menampilkan informasi tersebut secara interaktif dan riltime.

## Alert pada Form
Alert pada form ditampilkan dengan beberap tujuan :
- Apabila proses menghasilkan response error.
- Memuat petunjuk pengisian form.

Berikut ini adalah contoh menampilkan alert ketika proses bermasalah :
```
<div class="alert alert-danger mb-3" role="alert">
    <small>
        <b>Opps!!</b> Terjadi kesalahan pada saat insert data ke database.
    </small>
</div>
```
Berikut ini adalah contoh menampilkan alert pada form untuk petunjuk pengisian :
```
<div class="alert alert-info mb-3" role="alert">
    <small>
        File maksimal 2 Mb, dengan tipe file JPG, PNG dan Gif.
    </small>
</div>
```

## Bootstrap Toast untuk Hasil Proses Singkat

- Gunakan Toast untuk konfirmasi proses yang berhasil dan tidak memerlukan tindakan lanjutan, seperti tambah, edit, atau hapus data.
- Tempatkan Toast dalam container tetap di sudut kanan atas dengan `z-index` di atas modal, gunakan warna success, dan sediakan tombol tutup.
- Gunakan `role="status"`, `aria-live="polite"`, dan `aria-atomic="true"` agar hasil dapat diumumkan pembaca layar.
- Tutup otomatis setelah sekitar tiga detik dan hapus elemen Toast setelah event `hidden.bs.toast`.
- Gunakan alert di dalam form untuk validasi, kegagalan proses, dan petunjuk import yang perlu tetap terlihat; jangan menggantinya dengan Toast yang cepat menghilang.
