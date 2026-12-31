<?php
    // Validasi izin lalu tampilkan ringkasan penjualan yang akan dihapus
    $KodeIzin = 'Hapus Penjualan';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    $DataPenjualan = AmbilPenjualanWajib($Conn);
    $id_transaksi  = (int)$DataPenjualan['id_transaksi'];
    PeriksaHapusPenjualan($Conn, $DataPenjualan);
    echo '<input type="hidden" name="id_transaksi" value="' . $id_transaksi . '">';
    echo '<input type="hidden" name="versi" value="' . VersiPenjualan($Conn, $id_transaksi) . '">';
    BarisDetail('Kode', Esc($DataPenjualan['kode_transaksi']));
    BarisDetail('Tanggal', Esc(UtcKeLokal($DataPenjualan['datetime_transaksi'], 'd/m/Y H:i T')));
    BarisDetail('Member', NamaMember($DataPenjualan));
    BarisDetail('Total Tagihan', TampilJumlahKas($DataPenjualan['jumlah']));
    BarisDetail('Sudah Dibayar', TampilJumlahKas($DataPenjualan['pembayaran']));
    BarisDetail('Status', LabelStatusOperasional($DataPenjualan));

    // Barang yang kembali ke stok; barang yang datanya sudah dihapus tidak memiliki stok
    echo '<hr><h6 class="mb-3"><b>Stok Setelah Dihapus</b></h6>';
    foreach (GabungPerubahanStok(PerubahanStok(AmbilRincianPenjualan($Conn, $id_transaksi), 1), 'id_barang') as $id_barang => $jumlah) {
        $barang = AmbilBaris($Conn, 'barang', 'id_barang', (string)$id_barang);
        BarisDetail($barang['nama_barang'], FormatAngka((float)$barang['stok_barang'] + $jumlah) . ' ' . Esc($barang['satuan_barang']) . ' <small>(bertambah ' . FormatAngka($jumlah) . ')</small>');
    }

    // Uang yang sudah diterima dikeluarkan kembali dari setiap kas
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
    <div class="alert alert-warning mt-3"><small>Sesi stok opname sedang berjalan. Barang yang kembali ke stok dapat membuat hasil opname tidak sesuai.</small></div>
<?php } ?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    Rincian, pembayaran, catatan kas, dan tanggal temponya ikut terhapus dan tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus data tersebut?
</div>
