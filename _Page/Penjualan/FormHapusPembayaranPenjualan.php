<?php
    // Validasi izin lalu tampilkan ringkasan pembayaran yang akan dihapus
    $KodeIzin = 'Pembayaran Penjualan';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    [$DataPenjualan, $DataBayar] = AmbilPembayaranWajib($Conn, 'AmbilPenjualan');
    $AdalahPenjualan = $DataPenjualan['kategori_transaksi'] === 'Penjualan';
    $nominal         = (int)$DataBayar['nominal'];
    PeriksaPiutangUmum($DataPenjualan, (int)$DataPenjualan['selisih'] + $nominal);
    echo '<input type="hidden" name="id_transaksi_pembayaran" value="' . (int)$DataBayar['id_transaksi_pembayaran'] . '">';
    echo '<input type="hidden" name="versi" value="' . VersiPenjualan($Conn, (int)$DataPenjualan['id_transaksi']) . '">';
    BarisDetail('Kode', Esc($DataPenjualan['kode_transaksi']));
    BarisDetail('Tanggal', Esc(UtcKeLokal($DataBayar['datetime_pembayaran'], 'd/m/Y H:i T')));
    BarisDetail('Metode', LabelMetode($DataBayar['metode']));
    BarisDetail('Nominal', TampilJumlahKas($nominal));

    // Tampilkan sisa tagihan dan jumlah kas setelah pembayaran dihapus
    echo '<hr><h6 class="mb-3"><b>Setelah Dihapus</b></h6>';
    BarisDetail($AdalahPenjualan ? 'Sisa Piutang' : 'Sisa Utang', TampilJumlahKas((int)$DataPenjualan['selisih'] + $nominal));
    if ($DataBayar['nama_kas'] !== null) {
        BarisDetail('Jumlah Kas ' . $DataBayar['nama_kas'], LabelKasSesudah(JumlahKas($Conn, (int)$DataBayar['id_kas']) + ($AdalahPenjualan ? -$nominal : $nominal)));
    }

    // Transaksi yang sejak awal lunas belum memiliki tanggal tempo
    if (empty($DataPenjualan['tanggal_tempo'])) {
        echo '<p><small>Transaksi akan menjadi ' . ($AdalahPenjualan ? 'piutang' : 'utang') . '. Isi tanggal tempo dan tanggal peringatannya.</small></p>';
        $Prefix      = 'HapusBayar';
        $TempoTampil = true;
        include "../TransaksiOperasional/_FieldTempoOperasional.php";
    }
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    Pembayaran dan catatan kasnya akan dihapus dan tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus data tersebut?
</div>
