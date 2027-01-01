# Card
Berikut ini adalah aturan standar dalam pembuatan tampilan **Card** pada aplikasi agar terlihat konsisten.

## Tabel di dalam Card
Tabel tampil selebar card tanpa jarak di sisi kiri dan kanan. Aturannya ada pada `assets/css/style.css` dan berlaku otomatis jika susunannya salah satu dari berikut ini, tanpa class tambahan:
- `.card > .card-body > .row > .table-responsive > .table` untuk card daftar.
- `.card > .card-body > .table-responsive > .table` untuk card yang juga berisi judul, catatan, atau isi lain.

Jika tabel menjadi isi terakhir `card-body`, tabel langsung bertemu `card-footer` tanpa ruang kosong. Tabel di dalam modal tidak mengikuti aturan ini.

## Card Fitur Utama
Pada halaman fitur utama, bagian yang ditampilkan paling dominan adalah card yang berisikan tabel data.
Berikut ini adalah contoh tampilan card pada halaman utama :
```
<div class="card">
    <div class="card-header">
        <form action="javascript:void(0);" id="ProsesBatas">
            <div class="row">
                <div class="col-md-12 text-end mb-2">
                    <?php if ($IjinExportMember || $IjinImportMember) { ?>
                        <a class="btn btn-md btn-secondary btn-floating" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false" title="Opsi Lanjutan">
                            <i class="bi bi-three-dots-vertical"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                            <li class="dropdown-header text-start">
                                <h6>Option</h6>
                            </li>
                        <?php if ($IjinExportMember) { ?>
                            <li>
                                <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalExport">
                                    <i class="bi bi-cloud-arrow-down"></i> Export
                                </a>
                            </li>
                        <?php } ?>
                        <?php if ($IjinImportMember) { ?>
                            <li>
                                <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalImport">
                                    <i class="bi bi-download"></i> Import
                                </a>
                            </li>
                        <?php } ?>
                        </ul>
                    <?php } ?>
                    <button type="button" class="btn btn-md btn-outline-dark btn-floating" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter Data Member">
                        <i class="bi bi-search"></i>
                    </button>
                    <?php if ($IjinTambahMember) { ?>
                        <button type="button" class="btn btn-md btn-primary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalTambahAnggota" title="Tambah Data Member Baru">
                            <i class="bi bi-plus"></i>
                        </button>
                    <?php } ?>
                </div>
            </div>
        </form>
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

## Fungsi Setiap Bagian Card Daftar

- **Header** menampung opsi lanjutan, filter, dan tambah. Opsi lanjutan hanya tampil jika setidaknya satu tindakan import atau export diizinkan.
- **Body** menampung tabel responsif. Beri `id` pada `<tbody>` yang akan diisi melalui AJAX dan sediakan keadaan awal/kosong yang jelas.
- **Footer** menampilkan posisi halaman dan tombol Previous/Next. Nonaktifkan Previous di halaman pertama dan Next di halaman terakhir, termasuk saat hanya ada satu halaman.
- Saat isi tabel diperbarui melalui AJAX, pertahankan area tabel yang sama agar proses pemuatan tidak menggeser struktur card. Pada daftar member, gunakan transisi blur singkat saat data baru diterapkan.

## Card Form pada Halaman Utama
Gunakan card ini jika halaman utama fitur berisi form tanpa tabel data. Contoh penerapannya ada pada `_Page/SettingGeneral/SettingGeneral.php`.
```
<div class="col-md-6 mb-3 d-flex">
    <form action="javascript:void(0);" class="h-100 w-100" id="ProsesNamaFitur">
        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
        <div class="card h-100">
            <div class="card-header mb-3">
                <b class="card-title">
                    <i class="bi bi-image"></i> Judul Card
                </b>
            </div>
            <div class="card-body flex-grow-1">
                <div class="row mb-3">
                    <div class="col-md-12">
                        <label for="nama">Nama</label>
                        <input type="text" name="nama" id="nama" class="form-control" required>
                        <small>Keterangan singkat</small>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <label for="gambar">Gambar</label>
                        <label class="upload-dropzone" for="gambar">
                            <input type="file" name="gambar" id="gambar" class="upload-dropzone__input" accept="image/jpeg,image/png">
                            <i class="bi bi-cloud-arrow-up upload-dropzone__icon" aria-hidden="true"></i>
                            <span class="upload-dropzone__title">Seret gambar ke sini atau klik untuk memilih</span>
                            <small class="upload-dropzone__description">Maksimal 2 MB (JPG, PNG)</small>
                            <small class="upload-dropzone__filename">Belum ada file dipilih</small>
                        </label>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12" id="NotifikasiNamaFitur"></div>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-md btn-primary" id="ButtonNamaFitur">
                    <i class="bi bi-save"></i> Simpan
                </button>
            </div>
        </div>
    </form>
</div>
```

### Aturan Card Form
- **Jarak header dan body:** beri `card-header` class `mb-3` atau lebih besar agar isi form tidak menempel pada garis header.
- **Header** memuat ikon dan judul singkat dengan class `card-title`.
- **Body** menyusun setiap field dalam `row mb-3`: label, input, lalu keterangan `<small>` jika diperlukan. Area notifikasi diletakkan paling bawah.
- **Footer** memuat tombol simpan. Nonaktifkan tombol dan tampilkan spinner selama proses berjalan.
- **Beberapa card sejajar** memakai kolom `d-flex` dan card `h-100` agar tingginya sama, dan tersusun ke bawah pada layar kecil.
- **Input file selalu memakai dropzone** (`upload-dropzone`), bukan input file biasa. Tulis jenis dan ukuran maksimal sesuai validasi backend.
- **Skrip dropzone** sudah tersedia di `assets/js/main.js` untuk semua halaman. Jangan membuat ulang skripnya pada file JavaScript fitur.
- **Gambar yang sedang dipakai** ditampilkan di atas dropzone dengan bingkai garis tipis, agar tidak tertukar dengan garis putus-putus dropzone.
