<?php
    // Berkas pendukung: field form barang untuk modal tambah dan edit.
    // Pemanggil mengisi $DataBarang saat edit; tanpa $DataBarang field tampil kosong.
    if (!function_exists('HargaPerKategori')) {
        http_response_code(404);
        exit;
    }
    $ModeEdit    = !empty($DataBarang);
    $Prefix      = $ModeEdit ? 'Edit' : 'Tambah';
    $DaftarHarga = HargaPerKategori($Conn, (int)($DataBarang['id_barang'] ?? 0));
    $DaftarMulti = $ModeEdit ? SatuanMultiBarang($Conn, (int)$DataBarang['id_barang']) : [];
    $DaftarFoto  = $ModeEdit ? FotoBarang($Conn, (int)$DataBarang['id_barang']) : [];

    // Harga pokok pada form edit hanya tampil untuk pengguna yang boleh melihatnya
    $TampilHargaPokok = !$ModeEdit || IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') === 'Ada';

    // Satu baris satuan multi; dipakai untuk data yang sudah ada dan template baris baru
    $BarisSatuan = function ($nomor, $satuan = '', $konversi = '') use ($Prefix) {
        $id = $Prefix . 'SatuanMulti' . $nomor;
        return '
            <div class="row g-2 mb-2 align-items-end baris-berulang__item">
                <div class="col-5">
                    <label for="' . $id . '"><small>Nama Satuan</small></label>
                    <input type="text" class="form-control" name="satuan_multi[' . $nomor . ']" id="' . $id . '" maxlength="30" placeholder="Contoh: Box" value="' . Esc($satuan) . '" required>
                </div>
                <div class="col-5">
                    <label for="' . $id . 'Konversi"><small>Konversi</small></label>
                    <input type="number" class="form-control" name="konversi_multi[' . $nomor . ']" id="' . $id . 'Konversi" min="0.01" step="0.01" placeholder="Contoh: 10" value="' . Esc($konversi) . '" required>
                </div>
                <div class="col-2 text-end">
                    <button type="button" class="btn btn-md btn-outline-danger btn-floating hapus-baris" title="Hapus Satuan"><i class="bi bi-x"></i></button>
                </div>
            </div>
        ';
    };
?>
<div class="row">
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>KodeBarang">Kode Barang</label>
        <div class="input-group">
            <input type="text" class="form-control" name="kode_barang" id="<?php echo $Prefix; ?>KodeBarang" maxlength="50" value="<?php echo Esc($DataBarang['kode_barang'] ?? ''); ?>" required>
            <button type="button" class="btn btn-outline-secondary tombol-kode-acak" data-target="#<?php echo $Prefix; ?>KodeBarang" data-awalan="BRG-" data-panjang="8" title="Buat Kode Acak">
                <i class="bi bi-shuffle"></i> Generate
            </button>
        </div>
        <small>Huruf, angka, titik, garis miring, garis bawah, atau tanda hubung. Kode ini dicetak sebagai barcode</small>
    </div>
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>NamaBarang">Nama Barang</label>
        <input type="text" class="form-control" name="nama_barang" id="<?php echo $Prefix; ?>NamaBarang" maxlength="255" value="<?php echo Esc($DataBarang['nama_barang'] ?? ''); ?>" required>
    </div>
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>KategoriBarang">Kategori</label>
        <select class="form-control select2-form" name="kategori_barang" id="<?php echo $Prefix; ?>KategoriBarang" data-placeholder="Pilih atau ketik kategori baru" data-tags="true" data-maximum-input-length="100" required>
            <?php echo OpsiDariKolom($Conn, 'barang', 'kategori_barang', $DataBarang['kategori_barang'] ?? ''); ?>
        </select>
    </div>
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>SatuanBarang">Satuan</label>
        <select class="form-control select2-form" name="satuan_barang" id="<?php echo $Prefix; ?>SatuanBarang" data-placeholder="Pilih atau ketik satuan baru" data-tags="true" data-maximum-input-length="30" required>
            <?php echo OpsiDariKolom($Conn, 'barang', 'satuan_barang', $DataBarang['satuan_barang'] ?? ''); ?>
        </select>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="<?php echo $Prefix; ?>DeskripsiBarang">Deskripsi (opsional)</label>
        <textarea class="form-control" name="deskripsi_barang" id="<?php echo $Prefix; ?>DeskripsiBarang" rows="3" maxlength="2000"><?php echo Esc($DataBarang['deskripsi_barang'] ?? ''); ?></textarea>
    </div>
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>StokBarang"><?php echo $ModeEdit ? 'Stok Saat Ini' : 'Stok Awal'; ?></label>
        <?php if ($ModeEdit) { ?>
            <input type="text" class="form-control" id="EditStokBarang" value="<?php echo FormatAngka($DataBarang['stok_barang']) . ' ' . Esc($DataBarang['satuan_barang']); ?>" disabled>
            <small>Stok hanya berubah melalui transaksi dan stok opname</small>
        <?php } else { ?>
            <input type="number" class="form-control" name="stok_barang" id="TambahStokBarang" min="0" step="0.01" value="0" required>
            <small>Setelah disimpan, stok hanya berubah melalui transaksi dan stok opname</small>
        <?php } ?>
    </div>
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>StokMinimum">Stok Minimum</label>
        <input type="number" class="form-control" name="stok_minimum" id="<?php echo $Prefix; ?>StokMinimum" min="0" step="0.01" value="<?php echo Esc((float)($DataBarang['stok_minimum'] ?? 0)); ?>" required>
        <small>Barang ditandai "Stok Menipis" jika stoknya sama dengan atau kurang dari angka ini, sebagai pengingat untuk membeli lagi</small>
    </div>
</div>
<?php if ($TampilHargaPokok) { ?>
    <div class="row mb-3">
        <div class="col-md-12">
            <label for="<?php echo $Prefix; ?>HargaPokok">Harga Pokok</label>
            <div class="input-group">
                <span class="input-group-text">Rp</span>
                <input type="text" inputmode="numeric" class="form-control input-rupiah" name="harga_beli" id="<?php echo $Prefix; ?>HargaPokok" maxlength="17" value="<?php echo $ModeEdit ? RupiahUntukInput($DataBarang['harga_beli']) : ''; ?>" required>
            </div>
            <small>Harga beli per satuan utama, dipakai sebagai dasar perhitungan laba</small>
        </div>
    </div>
<?php } ?>
<div class="row">
    <div class="col-md-12"><b>Harga Jual</b></div>
    <?php if (empty($DaftarHarga)) { ?>
        <div class="col-md-12 mb-3">
            <div class="alert alert-warning mb-0"><small>Belum ada kategori harga. Tambahkan melalui menu Kategori Harga agar harga jual dapat diisi.</small></div>
        </div>
    <?php } else { ?>
        <div class="col-md-12 mb-2"><small>Harga per satuan utama. Kosongkan jika barang tidak dijual pada kategori tersebut</small></div>
    <?php } ?>
    <?php foreach ($DaftarHarga as $harga) { $idHarga = (int)$harga['id_barang_kategori_harga']; ?>
        <div class="col-md-6 mb-3">
            <label for="<?php echo $Prefix . 'Harga' . $idHarga; ?>"><?php echo Esc($harga['kategori_harga']); ?></label>
            <div class="input-group">
                <span class="input-group-text">Rp</span>
                <input type="text" inputmode="numeric" class="form-control input-rupiah" name="harga[<?php echo $idHarga; ?>]" id="<?php echo $Prefix . 'Harga' . $idHarga; ?>" maxlength="17" value="<?php echo RupiahUntukInput($harga['harga']); ?>">
            </div>
        </div>
    <?php } ?>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <b>Satuan Multi (opsional)</b><br>
        <small>Konversi adalah isi satu satuan multi dalam satuan utama. Contoh: 1 Box berisi 10 PCS, maka konversinya 10. Jika satuan utama Bungkus berisi 10 PCS, maka konversi PCS adalah 0,1</small>
        <div class="baris-berulang mt-2" data-maksimal="<?php echo MAKSIMAL_SATUAN_MULTI; ?>">
            <div class="baris-berulang__daftar">
                <?php foreach ($DaftarMulti as $i => $multi) {
                    echo $BarisSatuan($i + 1, $multi['satuan_multi'], (string)(float)$multi['konversi_multi']);
                } ?>
            </div>
            <template><?php echo $BarisSatuan('__NOMOR__'); ?></template>
            <button type="button" class="btn btn-sm btn-outline-primary tambah-baris">
                <i class="bi bi-plus"></i> Tambah Satuan
            </button>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-12">
        <b>Foto Barang (opsional)</b><br>
        <small>Maksimal <?php echo MAKSIMAL_FOTO_BARANG; ?> foto. Foto utama tampil pada daftar barang<?php echo $ModeEdit ? '' : ', yaitu foto yang pertama ditambahkan'; ?></small>
        <?php if ($DaftarFoto) { ?>
            <div class="row g-3 mt-1">
                <?php foreach ($DaftarFoto as $i => $foto) { $idFoto = (int)$foto['id_barang_foto']; ?>
                    <div class="col-6 col-md-4">
                        <div class="border rounded p-2 h-100">
                            <img src="<?php echo UrlFotoBarang($foto['file_foto']); ?>" alt="<?php echo Esc($foto['caption_foto'] ?: 'Foto barang'); ?>" class="foto-barang mb-2">
                            <input type="text" class="form-control form-control-sm mb-2" name="caption_lama[<?php echo $idFoto; ?>]" maxlength="50" placeholder="Caption" aria-label="Caption foto <?php echo $i + 1; ?>" value="<?php echo Esc($foto['caption_foto'] ?? ''); ?>">
                            <div class="form-check">
                                <input type="radio" class="form-check-input" name="foto_utama" id="FotoUtama<?php echo $idFoto; ?>" value="<?php echo $idFoto; ?>"<?php echo $i === 0 ? ' checked' : ''; ?>>
                                <label class="form-check-label" for="FotoUtama<?php echo $idFoto; ?>"><small>Foto utama</small></label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" name="hapus_foto[]" id="HapusFoto<?php echo $idFoto; ?>" value="<?php echo $idFoto; ?>">
                                <label class="form-check-label text-danger" for="HapusFoto<?php echo $idFoto; ?>"><small>Hapus foto</small></label>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
        <div class="baris-berulang mt-3" data-maksimal="<?php echo MAKSIMAL_FOTO_BARANG; ?>">
            <div class="baris-berulang__daftar"></div>
            <template>
                <div class="border rounded p-2 mb-3 baris-berulang__item">
                    <label class="upload-dropzone" for="<?php echo $Prefix; ?>Foto__NOMOR__">
                        <input type="file" name="foto[__NOMOR__]" id="<?php echo $Prefix; ?>Foto__NOMOR__" class="upload-dropzone__input" accept="image/jpeg,image/png,image/webp,image/gif">
                        <i class="bi bi-cloud-arrow-up upload-dropzone__icon" aria-hidden="true"></i>
                        <span class="upload-dropzone__title">Seret foto ke sini atau klik untuk memilih</span>
                        <small class="upload-dropzone__description">File foto maksimal 2 MB (JPG, PNG, WEBP, dan GIF)</small>
                        <small class="upload-dropzone__filename">Belum ada foto dipilih</small>
                    </label>
                    <div class="d-flex gap-2 mt-2 align-items-center">
                        <input type="text" class="form-control" name="caption_foto[__NOMOR__]" maxlength="50" placeholder="Caption, contoh: Tampak Depan" aria-label="Caption foto baru">
                        <button type="button" class="btn btn-md btn-outline-danger btn-floating flex-shrink-0 hapus-baris" title="Hapus Baris Foto"><i class="bi bi-x"></i></button>
                    </div>
                </div>
            </template>
            <button type="button" class="btn btn-sm btn-outline-primary tambah-baris">
                <i class="bi bi-plus"></i> Tambah Foto
            </button>
        </div>
    </div>
</div>
