<?php
    // Validasi izin lalu tampilkan ringkasan pembelian yang akan dihapus
    $KodeIzin = 'Hapus Pembelian';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";
    $DataPembelian = AmbilPembelianWajib($Conn);
    $id_transaksi  = (int)$DataPembelian['id_transaksi'];
    PeriksaUbahPembelian($Conn, $DataPembelian, 'dihapus');
    echo '<input type="hidden" name="id_transaksi" value="' . $id_transaksi . '">';
    echo '<input type="hidden" name="versi" value="' . VersiPenjualan($Conn, $id_transaksi) . '">';
    BarisDetail('Kode', Esc($DataPembelian['kode_transaksi']));
    BarisDetail('Tanggal', Esc(UtcKeLokal($DataPembelian['datetime_transaksi'], 'd/m/Y H:i T')));
    BarisDetail('Supplier', NamaSupplier($DataPembelian));
    BarisDetail('Total Tagihan', TampilJumlahKas($DataPembelian['jumlah']));
    BarisDetail('Sudah Dibayar', TampilJumlahKas($DataPembelian['pembayaran']));
    BarisDetail('Status', LabelStatusOperasional($DataPembelian));

    // Barang yang ditarik dari stok; barang yang datanya sudah dihapus tidak memiliki stok
    $kurang = false;
    echo '<hr><h6 class="mb-3"><b>Stok Setelah Dihapus</b></h6>';
    foreach (GabungPerubahanStok(PerubahanStok(AmbilRincianPenjualan($Conn, $id_transaksi), -1), 'id_barang') as $id_barang => $jumlah) {
        $barang = AmbilBaris($Conn, 'barang', 'id_barang', (string)$id_barang);
        $sisa   = round((float)$barang['stok_barang'] + $jumlah, 2);
        $kurang = $kurang || $sisa < 0;
        BarisDetail($barang['nama_barang'], FormatAngka($sisa) . ' ' . Esc($barang['satuan_barang']) . ' <small>(berkurang ' . FormatAngka(-$jumlah) . ')</small>' . ($sisa < 0 ? ' <span class="badge bg-danger">Tidak cukup</span>' : ''));
    }

    // Pembelian yang barangnya sudah terjual tidak dapat dihapus
    if ($kurang) {
        PesanGagal('Barang dari pembelian ini sudah terjual atau dipakai transaksi lain sehingga pembelian tidak dapat dihapus.');
    }

    // Uang yang sudah dibayarkan dikembalikan ke setiap kas
    $NamaKas = array_column(AmbilPembayaranOperasional($Conn, $id_transaksi), 'nama_kas', 'id_kas');
    unset($NamaKas['']);
    if (!empty($NamaKas)) {
        echo '<hr><h6 class="mb-3"><b>Jumlah Kas Setelah Dihapus</b></h6>';
        foreach ($NamaKas as $id_kas => $nama) {
            BarisDetail($nama, LabelKasSesudah(JumlahKas($Conn, (int)$id_kas, $id_transaksi)));
        }
    }
?>
<?php if ($Conn->query("SELECT 1 FROM stok_opename WHERE status = 0 LIMIT 1")->num_rows > 0) { ?>
    <div class="alert alert-warning mt-3"><small>Sesi stok opname sedang berjalan. Barang yang ditarik dari stok dapat membuat hasil opname tidak sesuai.</small></div>
<?php } ?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    Rincian, pembayaran, catatan kas, tanggal tempo, dan batch yang hanya dipakai pembelian ini ikut terhapus dan tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus data tersebut?
</div>
