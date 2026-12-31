<?php
    // Validasi izin lalu tampilkan ringkasan pembayaran yang akan dihapus
    $KodeIzin = 'Pembayaran Transaksi Operasional';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    [$DataTransaksi, $DataBayar] = AmbilPembayaranWajib($Conn);
    $nominal = (int)$DataBayar['nominal'];
    echo '<input type="hidden" name="id_transaksi_pembayaran" value="' . (int)$DataBayar['id_transaksi_pembayaran'] . '">';
    echo '<input type="hidden" name="versi" value="' . VersiOperasional($Conn, (int)$DataTransaksi['id_transaksi']) . '">';
    BarisDetail('Kode', Esc($DataTransaksi['kode_transaksi']));
    BarisDetail('Tanggal', Esc(UtcKeLokal($DataBayar['datetime_pembayaran'], 'd/m/Y H:i T')));
    BarisDetail('Metode', LabelMetode($DataBayar['metode']));
    BarisDetail('Nominal', TampilJumlahKas($nominal));

    // Tampilkan sisa utang dan jumlah kas setelah pembayaran dihapus
    echo '<hr><h6 class="mb-3"><b>Setelah Dihapus</b></h6>';
    BarisDetail('Sisa Utang', TampilJumlahKas((int)$DataTransaksi['selisih'] + $nominal));
    if ($DataBayar['nama_kas'] !== null) {
        BarisDetail('Jumlah Kas ' . $DataBayar['nama_kas'], TampilJumlahKas(JumlahKas($Conn, (int)$DataBayar['id_kas']) + $nominal));
    }

    // Transaksi yang sejak awal lunas belum memiliki tanggal tempo
    if (empty($DataTransaksi['tanggal_tempo'])) {
        echo '<p><small>Transaksi akan menjadi utang. Isi tanggal tempo dan tanggal peringatannya.</small></p>';
        $Prefix      = 'HapusBayar';
        $TempoTampil = true;
        include "_FieldTempoOperasional.php";
    }
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    Pembayaran dan catatan kasnya akan dihapus dan tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus data tersebut?
</div>
