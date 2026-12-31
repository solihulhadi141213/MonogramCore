<?php
    // Validasi izin lalu tampilkan form hasil hitung barang
    $KodeIzin = 'Edit Stok Opname';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    [$DataSesi, $DataRincian] = AmbilRincianWajib($Conn);
    WajibSesiBerjalan($DataSesi);
    $SudahDihitung = $DataRincian['id_stok_opename_barang'] !== null;
    $LihatHarga    = IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') === 'Ada';

    // Jika hitungan diperbaiki, stok awal = stok saat ini dikurangi selisih yang sudah diterapkan sebelumnya
    $stok_sistem = round((float)$DataRincian['stok_barang'], 2);
    $awal_baru   = round($stok_sistem - (float)$DataRincian['stok_gap'], 2);
    echo '<input type="hidden" name="id_rincian" value="' . (int)$DataSesi['id_stok_opename'] . '-' . (int)$DataRincian['id_barang'] . '">';
    echo '<input type="hidden" name="stok_sistem" value="' . $stok_sistem . '">';
    BarisDetail('Kode', Esc($DataRincian['kode_barang']));
    BarisDetail('Barang', Esc($DataRincian['nama_barang']));
    BarisDetail('Satuan', Esc($DataRincian['satuan_barang']));
    if ($LihatHarga) {
        BarisDetail('Harga Pokok', '<span id="HargaRincian"></span>');
    }
    BarisDetail('Stock Awal', '<span id="StokAwalRincian"></span>');
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="StokAkhirRincian">Stock Akhir</label>
        <input type="number" class="form-control" name="stok_akhir" id="StokAkhirRincian" min="0" step="0.01" inputmode="decimal" required
            value="<?php echo $SudahDihitung ? (float)$DataRincian['stok_akhir'] : ''; ?>"
            data-awal="<?php echo $awal_baru; ?>"
            <?php if ($SudahDihitung) { ?>data-tercatat="<?php echo (float)$DataRincian['stok_akhir']; ?>" data-awal-tercatat="<?php echo (float)$DataRincian['stok_awal']; ?>"<?php } ?>
            <?php if ($LihatHarga) { ?>data-harga-tercatat="<?php echo (float)$DataRincian['harga']; ?>" data-harga="<?php echo (float)$DataRincian['harga_barang']; ?>"<?php } ?>>
        <small>Isi dengan jumlah fisik barang. Stok barang akan diganti dengan angka ini saat disimpan.</small>
    </div>
</div>
<?php
    // Selisih dan jumlah dihitung langsung oleh StockOpename.js saat stok akhir diketik
    BarisDetail('Selisih', '<span id="SelisihRincian">-</span>');
    if ($LihatHarga) {
        BarisDetail('Jumlah', '<span id="JumlahRincian">-</span>');
    }
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="KeteranganRincian">Keterangan</label>
        <textarea class="form-control" name="keterangan" id="KeteranganRincian" rows="2" maxlength="250"><?php echo Esc($DataRincian['keterangan']); ?></textarea>
        <small>Wajib diisi jika terdapat selisih</small>
    </div>
</div>
