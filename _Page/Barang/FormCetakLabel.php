<?php
    // Validasi izin lalu tampilkan form cetak label; barang yang dipilih dari tabel langsung terisi
    $KodeIzin = 'Cetak Label Barang';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiBarang.php";
    include "_UkuranLabel.php";
    $DataBarang = empty($_POST['id_barang']) ? null : AmbilDataWajib($Conn, 'barang', 'id_barang', 'Barang');

    // Satu baris barang dan jumlah label; dipakai untuk baris awal dan template baris baru
    $BarisLabel = function ($nomor, $barang = null) {
        $pilihan = $barang === null ? '' : '<option value="' . (int)$barang['id_barang'] . '" selected>' . Esc($barang['kode_barang'] . ' - ' . $barang['nama_barang']) . '</option>';
        return '
            <div class="row g-2 mb-2 align-items-end baris-berulang__item">
                <div class="col-7">
                    <label for="LabelBarang' . $nomor . '"><small>Barang</small></label>
                    <select class="form-control select2-form" name="barang[' . $nomor . ']" id="LabelBarang' . $nomor . '" data-url="_Page/Barang/PilihanBarang.php" data-placeholder="Pilih barang" required>
                        <option value=""></option>' . $pilihan . '
                    </select>
                </div>
                <div class="col-3">
                    <label for="LabelJumlah' . $nomor . '"><small>Jumlah</small></label>
                    <input type="number" class="form-control" name="jumlah[' . $nomor . ']" id="LabelJumlah' . $nomor . '" min="1" max="' . MAKSIMAL_LABEL . '" step="1" value="1" required>
                </div>
                <div class="col-2 text-end">
                    <button type="button" class="btn btn-md btn-outline-danger btn-floating hapus-baris" title="Hapus Barang"><i class="bi bi-x"></i></button>
                </div>
            </div>
        ';
    };
?>
<div class="row mb-3">
    <div class="col-md-12">
        <div class="baris-berulang" data-maksimal="<?php echo MAKSIMAL_BARIS_LABEL; ?>">
            <div class="baris-berulang__daftar"><?php echo $BarisLabel(1, $DataBarang); ?></div>
            <template><?php echo $BarisLabel('__NOMOR__'); ?></template>
            <button type="button" class="btn btn-sm btn-outline-primary tambah-baris">
                <i class="bi bi-plus"></i> Tambah Barang
            </button>
        </div>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="UkuranLabel">Ukuran Label</label>
        <select class="form-control" name="ukuran" id="UkuranLabel">
            <?php foreach (UKURAN_LABEL as $kode => $ukuran) { ?>
                <option value="<?php echo $kode; ?>"><?php echo $ukuran[0]; ?></option>
            <?php } ?>
        </select>
        <small>Saat mencetak, pilih skala 100% atau ukuran asli agar barcode mudah dipindai</small>
    </div>
</div>
<div class="row">
    <div class="col-md-12">
        <label for="HargaLabel">Harga Pada Label</label>
        <select class="form-control" name="id_barang_kategori_harga" id="HargaLabel">
            <option value="">Tanpa Harga</option>
            <?php foreach (HargaPerKategori($Conn) as $kategori) { ?>
                <option value="<?php echo (int)$kategori['id_barang_kategori_harga']; ?>"><?php echo Esc($kategori['kategori_harga']); ?></option>
            <?php } ?>
        </select>
    </div>
</div>
