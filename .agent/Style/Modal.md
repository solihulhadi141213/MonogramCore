# Modal
Berikut ini adalah aturan pembuatan tampilan modal berdasarkan fungsi dan kegunaannya.

## Modal Form Tambah Data
Modal form tambah data dibuat berdasarkan banyaknya parameter yang akan dibuat form.
- Boleh menggunakan berbagai ukuran minimal `modal-md`.
- Menyesuaikan judul modal sesuai konteks fitur
Berikut contoh modal form tambah :
```
<div class="modal fade" id="ModalTambahAnggota" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambahAnggota" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Tambah Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col col-md-12">
                            <label for="nama">Nama Lengkap</label>
                            <input type="text" name="nama" id="nama" class="form-control" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col col-md-12">
                            <label for="kontak">No. Kontak</label>
                            <input type="text" name="kontak" id="kontak" class="form-control" placeholder="0812xxxxxxxx">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col col-md-12">
                            <label for="email">Email</label>
                            <input type="email" name="email" id="email" class="form-control" placeholder="email@domain.com">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col col-md-12">
                            <label for="foto">Foto Member</label>
                            <label class="upload-dropzone" id="DropzoneFotoAnggota" for="foto">
                                <input type="file" name="foto" id="foto" class="upload-dropzone__input" accept="image/jpeg,image/png,image/gif">
                                <i class="bi bi-cloud-arrow-up upload-dropzone__icon" aria-hidden="true"></i>
                                <span class="upload-dropzone__title">Seret foto ke sini atau klik untuk memilih</span>
                                <small class="upload-dropzone__description">File foto maksimal 2 MB (JPG, JPEG, PNG, dan GIF)</small>
                                <small class="upload-dropzone__filename" id="NamaFileFotoAnggota">Belum ada foto dipilih</small>
                            </label>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12" id="NotifikasiTambahAnggota">
                            <!-- Notifikasi Tambah Member Muncul Disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-dark" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
```

## Modal Edit Data

- Gunakan susunan field yang sama dengan modal tambah untuk jenis data yang sama.
- Letakkan isi form yang diambil melalui AJAX di dalam `modal-body`; tampilkan indikator pemuatan pada target tersebut sebelum respons diterima.
- Sertakan ID data dan token CSRF sebagai input tersembunyi di dalam form yang dikirim.
- Letakkan notifikasi validasi/proses dekat dengan form dan gunakan footer untuk tombol submit dan tutup.

## Modal Detail dan Konfirmasi Hapus

- Detail menggunakan modal ringkas (`modal-md`) dan menampilkan identitas dalam pasangan label/nilai. Foto profil member dan pengguna ditampilkan bulat dengan ukuran `140px` dan `object-fit: cover`.
- Detail dan konfirmasi hapus memakai susunan yang sama, mengikuti `_Page/Anggota/FormDetailAnggota.php`: foto (jika ada), garis `<hr>`, lalu setiap data dalam `row mb-3` dengan label `col-4` dan nilai `col-8`. Jangan menambahkan kolom titik dua atau mengecilkan teks dengan `<small>`.
- Contoh baris data:

```
<div class="row mb-3">
    <div class="col-4">Nama Lengkap</div>
    <div class="col-8"><span class="text text-muted text-break">Nilai</span></div>
</div>
```

- Konfirmasi hapus menampilkan ringkasan data yang akan dihapus dan peringatan `alert-danger`; tombol submit menyatakan tindakan secara jelas, misalnya `Ya, Hapus`.
- Jangan menaruh input edit di modal detail atau meminta konfirmasi hapus hanya dengan ikon tanpa label.

## Modal Filter, Import, dan Export

- Filter menggunakan modal ringkas. Susun batas, urutan, dasar pencarian, dan input kata kunci secara vertikal; fokuskan input kata kunci setelah jenis pencarian dipilih.
- Import menggunakan modal lebih lebar bila perlu memuat petunjuk, template unduhan, dropzone, dan hasil proses. Tampilkan petunjuk dengan `alert-info`.
- Export menggunakan modal ringkas untuk ringkasan jumlah data dan tombol mulai export. Arahkan file hasil ke tab baru jika proses mengirim unduhan.
- Semua form proses menyertakan token CSRF dan tombol tutup Bootstrap standar.

## Dropzone File pada Form

- Gunakan dropzone ketika pengguna perlu memilih atau menyeret file ke form.
- Area dropzone memakai `<label>` yang terhubung ke input file tersembunyi, ikon unggah, petunjuk singkat, dan nama file terpilih.
- Pertahankan tinggi minimum `150px`, lebar penuh, sudut `10px`, garis putus-putus biru (`2px dashed #0D6EFD`), latar `#F8FBFF`, serta fokus keyboard yang terlihat.
- Perbarui nama file setelah pemilihan atau drop; gunakan status visual `is-dragover` saat file berada di atas area dan `has-file` setelah file dipilih.
- Skrip dropzone tersedia di `assets/js/main.js` untuk semua halaman dan form yang dimuat lewat AJAX; jangan membuat ulang di file fitur.
- Jenis dan batas file dijelaskan dekat dropzone sesuai validasi endpoint fitur, bukan diasumsikan sama untuk semua jenis unggahan.

## Area Gulir untuk Daftar Panjang

- Bungkus tabel atau checklist panjang di dalam modal dengan class `area-gulir`, misalnya daftar fitur bawaan level dan izin akses, agar tombol pada footer tetap mudah dijangkau.
- Tinggi maksimal area adalah `24rem`, dan judul kolom (`thead th`) tetap terlihat saat digulir.
- Sertakan `tabindex="0"`, `role="region"`, dan `aria-label` agar area dapat digulir dengan keyboard.

```
<div class="area-gulir" tabindex="0" role="region" aria-label="Daftar fitur">
    <table class="table table-hover align-middle mb-0">...</table>
</div>
```

## Select2 pada Form

- Gunakan Select2 untuk pilihan yang banyak atau perlu dicari, seperti kategori fitur. Pilihan singkat tetap memakai `<select>` biasa.
- Beri class `select2-form`. Select2 diaktifkan otomatis oleh `assets/js/main.js`, termasuk pada isi modal yang dimuat melalui `FormAjax.modal`; jangan mengaktifkannya ulang di file fitur.
- Atur perilakunya melalui atribut `data-*`: `data-placeholder` untuk petunjuk, dan `data-tags="true"` jika pengguna boleh mengetik pilihan baru. Batasi panjangnya dengan `data-maximum-input-length` sesuai validasi backend.
- Pilihan pertama adalah `<option value=""></option>` agar petunjuk dapat tampil.

```
<select name="kategori" id="kategori" class="form-control select2-form" data-placeholder="Pilih atau ketik kategori baru" data-tags="true" data-maximum-input-length="50" required>
    <option value=""></option>
    <option value="Barang">Barang</option>
</select>
```
