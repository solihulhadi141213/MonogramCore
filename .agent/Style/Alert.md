# Penggunaan Alert
Komponen alert digunakan untuk memberikan keterangan kepada user atas proses atau penjelasan fitur tertentu.

## Jenis Alert Dan Penggunaannya
1. `alert-danger` : Hanya digunakan pada proses atau fitur yang bersifat kritis dan sangat penting.
2. `alert-warning`: Digunakan untuk menyampaikan redaksi peringatan pada user, namun proses masih bisa dilanjutkan.
3. `alert-success`: Digunakan untuk memberi tahu user bahwa sebuah proses berhasil.
4. `alert-info`   : Digunakan untuk memberi tahu user tentang sebuah fitur.
5. `alert-primary`: Digunakan untuk memberi tahu user atas bagian tertentu pada aplikasi adalah fitur utama yang biasa digunakan.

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