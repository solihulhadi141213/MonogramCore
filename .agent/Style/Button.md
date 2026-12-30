# Button
Berikut ini adalah standar style **button** yang digunakan berdasarkan fungsinya.
Setiap pengembangan dan perubahan tampilan, harus mengacu pada dokumen ini.

## Button Option
Button option digunakan untuk menampilkan dropdown yang berisikan sub menu tindakan pada sebuah fitur atau data. 
Button Option juga dapat digunakan pada baris tabel untuk melakukan tindakan pada sebuah baris data ataupun opsi tindakan pada halamn utama sebuah fitur.

Gunakan contoh style berikut untuk tombol option pada halaman utama fitur :
```
<a class="btn btn-md btn-secondary btn-floating" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false" title="Opsi Lanjutan">
    <i class="bi bi-three-dots-vertical"></i>
</a>
<ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
    <li class="dropdown-header text-start">
        <h6>Option</h6>
    </li>
    <li>
        <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalExport">
            <i class="bi bi-cloud-arrow-down"></i> Export
        </a>
    </li>
    <li>
        <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalImport">
            <i class="bi bi-download"></i> Import
        </a>
    </li>
</ul>
```

Gunakan style berikut untuk  tombol option pada tabel:
```
<a class="btn btn-sm btn-outline-secondary btn-floating" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false">
    <i class="bi bi-three-dots-vertical"></i>
</a>
<ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
    <li class="dropdown-header text-start">
        <h6>Option</h6>
    </li>
    <li>
        <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalDetailAnggota" data-id="'.$id_anggota.'">
            <i class="bi bi-info-circle"></i> Detail
        </a>
    </li>
    <li>
        <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalEditAnggota" data-id="'.$id_anggota.'">
            <i class="bi bi-pencil"></i> Edit
        </a>
    </li>
    <li>
        <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalHapusAnggota" data-id="'.$id_anggota.'">
            <i class="bi bi-x"></i> Hapus
        </a>
    </li>
</ul>
```

## Button Filter
Button filter biasanya akan tampil di atas tabel. Berfungsi untuk menampilkan form filter.
Gunakan style berikut untuk tombol filter :
```
<button type="button" class="btn btn-md btn-outline-dark btn-floating" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter Data ">
    <i class="bi bi-search"></i>
</button>
```
**Keterangan :** Nilai atribut `data-bs-target` dan `title` mungkin akan berbeda setiap fitur.

## Button Tambah
Button tambah biasanya diletakan di atas tabel. Berfungsi untuk menampilkan form tambah. Gunakan style berikut untuk tombol tambah :

```
<button type="button" class="btn btn-md btn-primary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalTambah" title="Tambah Data">
    <i class="bi bi-plus"></i>
</button>
```
**Keterangan :** Nilai atribut `data-bs-target` dan `title` mungkin akan berbeda setiap fitur.

## Button Submit Pada Modal
Pada sebuah Form di dalam modal, terdiri dati tombol submit untuk mengeksekusi form dan tombol tutup. Gunakan style berikut :
```
<div class="modal-footer">
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-search"></i> Filter
    </button>
    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
        <i class="bi bi-x-circle"></i> Tutup
    </button>
</div>
```
**Keterangan :** Bagian `<i class="bi bi-search"></i> Filter` Dapat disesuaikan dengan kebutuhan.

## Button Pagging
Button Pagging digunakan untuk memindahkan satu halaman ke halaman lain. Biasanya tombol halaman diletakan di bawah data tabel. berikut ini contoh implementasinya :
```
<div class="card">
    <div class="card-header">
        <div class="row">
            <div class="col-md-12 text-end mb-2">
                <button type="button" class="btn btn-md btn-outline-dark btn-floating" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter Data Member">
                    <i class="bi bi-search"></i>
                </button>
                <button type="button" class="btn btn-md btn-primary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalTambahAnggota" title="Tambah Data Member Baru">
                    <i class="bi bi-plus"></i>
                </button>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="row mb-3">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <td align="center"><b>No</b></td>
                            <td align="left"><b>Nama</b></td>
                            <td align="left"><b>Kontak</b></td>
                            <td align="left"><b>Email</b></td>
                            <td align="left"><b>Terdaftar</b></td>
                            <td align="center"><b>Opsi</b></td>
                        </tr>
                    </thead>
                    <tbody id="TabelAnggota">
                        <tr>
                            <td colspan ="6" class="text-center">
                                <span class="text-danger">
                                    Tidak Ada Data Yang Ditampilkan!
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="card-footer">
        <div class="row">
            <div class="col-6">
                <small id="page_info">
                    Page 1 Of 1
                </small>
            </div>
            <div class="col-6 text-end">
                <button type="button" class="btn btn-md btn-info btn-floating" id="prev_button" disabled>
                    <i class="bi bi-chevron-left"></i>
                </button>
                <button type="button" class="btn btn-md btn-info btn-floating" id="next_button" disabled>
                    <i class="bi bi-chevron-right"></i>
                </button>
            </div>
        </div>

    </div>
</div>
```
**Keterangan :**
- Tombol `id="prev_button"` digunakan untuk mundur.
- Tombol `id="next_button"` digunakan untuk maju.

## Visibilitas Berdasarkan Izin

- Tampilkan tombol tambah, import, export, detail, edit, dan hapus hanya jika pengguna memiliki izin untuk tindakan tersebut.
- Jika semua tindakan pada baris tidak diizinkan, sembunyikan tombol option beserta dropdown-nya.
- Pemeriksaan izin di tampilan tidak menggantikan pemeriksaan izin pada endpoint backend.

## Tautan Nama pada Tabel

Gunakan nama sebagai pemicu detail hanya jika pengguna memiliki izin detail. Jika tidak, tampilkan nama sebagai teks biasa agar tidak ada pemicu modal yang tidak dapat digunakan.

