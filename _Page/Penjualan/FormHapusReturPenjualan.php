<?php
    // Validasi izin lalu tampilkan ringkasan retur yang akan dihapus
    $KodeIzin = 'Retur Penjualan';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    [$DataRetur, $retur, $DataPenjualan] = AmbilReturWajib($Conn);
    $id_retur = (int)$DataRetur['id_transaksi'];
    $rincian  = AmbilRincianPenjualan($Conn, $id_retur);
    echo '<input type="hidden" name="id_transaksi" value="' . $id_retur . '">';
    echo '<input type="hidden" name="versi" value="' . VersiPenjualan($Conn, $id_retur) . '">';
    BarisDetail('Kode', Esc($DataRetur['kode_transaksi']));
    BarisDetail('Tanggal', Esc(UtcKeLokal($DataRetur['datetime_transaksi'], 'd/m/Y H:i T')));
    BarisDetail('Penjualan Asal', Esc($DataPenjualan['kode_transaksi']));
    BarisDetail('Member', NamaMember($DataRetur));
    BarisDetail('Barang', Esc($rincian[0]['nama_barang'] ?? '-') . (empty($rincian) ? '' : ' ' . FormatAngka($rincian[0]['qty']) . ' ' . Esc($rincian[0]['satuan'])) . '<br><small>' . Esc($retur['kondisi_barang']) . '</small>');
    BarisDetail('Nilai Retur', TampilJumlahKas($DataRetur['jumlah']));
    BarisDetail('Uang Dikembalikan', TampilJumlahKas($DataRetur['pembayaran']));

    // Stok, piutang, dan kas setelah retur dihapus
    echo '<hr><h6 class="mb-3"><b>Setelah Dihapus</b></h6>';
    foreach ($retur['kondisi_barang'] === 'Layak Jual' ? GabungPerubahanStok(PerubahanStok($rincian, 1), 'id_barang') : [] as $id_barang => $jumlah) {
        $barang = AmbilBaris($Conn, 'barang', 'id_barang', (string)$id_barang);
        $sisa   = round((float)$barang['stok_barang'] - $jumlah, 2);
        BarisDetail('Stok ' . $barang['nama_barang'], FormatAngka($sisa) . ' ' . Esc($barang['satuan_barang']) . ' <small>(berkurang ' . FormatAngka($jumlah) . ')</small>' . ($sisa < 0 ? ' <span class="badge bg-danger">Tidak cukup</span>' : ''));
    }
    if ($retur['potong_piutang'] > 0) {
        BarisDetail('Piutang ' . $DataPenjualan['kode_transaksi'], TampilJumlahKas((int)$DataPenjualan['selisih'] + (int)$retur['potong_piutang']));
    }
    $NamaKas = array_column(AmbilPembayaranOperasional($Conn, $id_retur), 'nama_kas', 'id_kas');
    unset($NamaKas['']);
    foreach ($NamaKas as $id_kas => $nama) {
        BarisDetail('Kas ' . $nama, LabelKasSesudah(JumlahKas($Conn, (int)$id_kas, $id_retur)));
    }
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    Rincian, pengembalian uang, catatan kas, dan tanggal temponya ikut terhapus dan tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus data tersebut?
</div>
