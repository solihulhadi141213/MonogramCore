<?php
    // Tampilkan form minimal barang baru; stok dan harga pokoknya diisi oleh pembelian
    $KodeIzin = 'Tambah Barang';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
?>
<div class="mb-3">
    <label for="KodeBarangBaru">Kode Barang (opsional)</label>
    <input type="text" class="form-control" name="kode_barang" id="KodeBarangBaru" maxlength="50" placeholder="Scan atau ketik barcode">
    <small>Kosongkan jika barang belum memiliki barcode, sistem akan membuatkan kodenya</small>
</div>
<div class="mb-3">
    <label for="NamaBarangBaru">Nama Barang</label>
    <input type="text" class="form-control" name="nama_barang" id="NamaBarangBaru" maxlength="255" required>
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label for="KategoriBarangBaru">Kategori</label>
        <select class="form-control select2-form" name="kategori_barang" id="KategoriBarangBaru" data-placeholder="Pilih atau ketik kategori baru" data-tags="true" data-maximum-input-length="100" required>
            <?php echo OpsiDariKolom($Conn, 'barang', 'kategori_barang', ''); ?>
        </select>
    </div>
    <div class="col-md-6 mb-3">
        <label for="SatuanBarangBaru">Satuan</label>
        <select class="form-control select2-form" name="satuan_barang" id="SatuanBarangBaru" data-placeholder="Pilih atau ketik satuan baru" data-tags="true" data-maximum-input-length="30" required>
            <?php echo OpsiDariKolom($Conn, 'barang', 'satuan_barang', ''); ?>
        </select>
    </div>
</div>
<div class="row">
    <?php foreach (HargaPerKategori($Conn) as $harga) { $id = (int)$harga['id_barang_kategori_harga']; ?>
        <div class="col-md-6 mb-3">
            <label for="HargaBarangBaru<?php echo $id; ?>">Harga Jual <?php echo Esc($harga['kategori_harga']); ?> (opsional)</label>
            <div class="input-group">
                <span class="input-group-text">Rp</span>
                <input type="text" inputmode="numeric" class="form-control input-rupiah" name="harga[<?php echo $id; ?>]" id="HargaBarangBaru<?php echo $id; ?>" maxlength="17">
            </div>
        </div>
    <?php } ?>
</div>
