<?php
    // Validasi izin lalu tampilkan form diskon untuk beberapa barang atau satu kategori
    $KodeIzin = 'Tambah Diskon';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiDiskon.php";
    $Prefix         = 'Massal';
    $DaftarKategori = $Conn->query("SELECT kategori_barang, COUNT(*) AS jumlah FROM barang GROUP BY kategori_barang ORDER BY kategori_barang ASC")->fetch_all(MYSQLI_ASSOC);
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="SumberDiskon">Terapkan Pada</label>
        <select class="form-control" name="sumber" id="SumberDiskon" required>
            <option value="barang">Beberapa Barang</option>
            <option value="kategori">Satu Kategori Barang</option>
        </select>
    </div>
</div>
<div class="row mb-3 sumber-diskon" data-sumber="barang">
    <div class="col-md-12">
        <label for="MassalBarangDiskon">Barang</label>
        <select class="form-control select2-form" name="barang[]" id="MassalBarangDiskon" data-url="_Page/Barang/PilihanBarang.php" data-placeholder="Pilih barang" data-maximum-selection-length="<?php echo MAKSIMAL_BARANG_DISKON; ?>" multiple required></select>
        <small>Maksimal <?php echo MAKSIMAL_BARANG_DISKON; ?> barang</small>
    </div>
</div>
<div class="row mb-3 sumber-diskon d-none" data-sumber="kategori">
    <div class="col-md-12">
        <label for="MassalKategoriDiskon">Kategori Barang</label>
        <select class="form-control select2-form" name="kategori_barang" id="MassalKategoriDiskon" data-placeholder="Pilih kategori" required disabled>
            <option value=""></option>
            <?php foreach ($DaftarKategori as $kategori) { ?>
                <option value="<?php echo Esc($kategori['kategori_barang']); ?>"><?php echo Esc($kategori['kategori_barang']) . ' (' . number_format($kategori['jumlah'], 0, ',', '.') . ' barang)'; ?></option>
            <?php } ?>
        </select>
        <small>Diskon dibuat untuk semua barang yang saat ini ada pada kategori tersebut</small>
    </div>
</div>
<?php include "_FieldPeriodeDiskon.php"; ?>
