<?php
    // Validasi izin lalu tampilkan ringkasan retur yang akan dihapus
    $KodeIzin = 'Retur Pembelian';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";
    [$DataRetur, $retur, $DataPembelian] = AmbilReturPembelianWajib($Conn);
    $id_retur = (int)$DataRetur['id_transaksi'];
    $rincian  = AmbilRincianPenjualan($Conn, $id_retur);
    echo '<input type="hidden" name="id_transaksi" value="' . $id_retur . '">';
    echo '<input type="hidden" name="versi" value="' . VersiPenjualan($Conn, $id_retur) . '">';
    BarisDetail('Kode', Esc($DataRetur['kode_transaksi']));
    BarisDetail('Tanggal', Esc(UtcKeLokal($DataRetur['datetime_transaksi'], 'd/m/Y H:i T')));
    BarisDetail('Pembelian Asal', Esc($DataPembelian['kode_transaksi']));
    BarisDetail('Supplier', NamaSupplier($DataRetur));
    BarisDetail('Barang', Esc($rincian[0]['nama_barang'] ?? '-') . (empty($rincian) ? '' : ' ' . FormatAngka($rincian[0]['qty']) . ' ' . Esc($rincian[0]['satuan'])));
    BarisDetail('Nilai Retur', TampilJumlahKas($DataRetur['jumlah']));
    BarisDetail('Uang Diterima', TampilJumlahKas($DataRetur['pembayaran']));

    // Stok, utang, dan kas setelah retur dihapus
    echo '<hr><h6 class="mb-3"><b>Setelah Dihapus</b></h6>';
    foreach (GabungPerubahanStok(PerubahanStok($rincian, 1), 'id_barang') as $id_barang => $jumlah) {
        $barang = AmbilBaris($Conn, 'barang', 'id_barang', (string)$id_barang);
        $sisa   = round((float)$barang['stok_barang'] + $jumlah, 2);
        BarisDetail('Stok ' . $barang['nama_barang'], FormatAngka($sisa) . ' ' . Esc($barang['satuan_barang']) . ' <small>(bertambah ' . FormatAngka($jumlah) . ')</small>');
    }
    if ($retur['potong_piutang'] > 0) {
        BarisDetail('Utang ' . $DataPembelian['kode_transaksi'], TampilJumlahKas((int)$DataPembelian['selisih'] + (int)$retur['potong_piutang']));
    }
    $NamaKas = array_column(AmbilPembayaranOperasional($Conn, $id_retur), 'nama_kas', 'id_kas');
    unset($NamaKas['']);
    foreach ($NamaKas as $id_kas => $nama) {
        BarisDetail('Kas ' . $nama, LabelKasSesudah(JumlahKas($Conn, (int)$id_kas, $id_retur)));
    }
?>
<?php if ($Conn->query("SELECT 1 FROM stok_opename WHERE status = 0 LIMIT 1")->num_rows > 0) { ?>
    <div class="alert alert-warning mt-3"><small>Sesi stok opname sedang berjalan. Barang yang kembali ke stok dapat membuat hasil opname tidak sesuai.</small></div>
<?php } ?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    Rincian, penerimaan uang, dan catatan kasnya ikut terhapus dan tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus data tersebut?
</div>
