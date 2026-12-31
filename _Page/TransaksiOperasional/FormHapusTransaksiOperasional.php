<?php
    // Validasi izin lalu tampilkan ringkasan transaksi yang akan dihapus
    $KodeIzin = 'Hapus Transaksi Operasional';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    $DataTransaksi = AmbilOperasionalWajib($Conn);
    $id_transaksi  = (int)$DataTransaksi['id_transaksi'];
    echo '<input type="hidden" name="id_transaksi" value="' . $id_transaksi . '">';
    echo '<input type="hidden" name="versi" value="' . VersiOperasional($Conn, $id_transaksi) . '">';
    BarisDetail('Kode', Esc($DataTransaksi['kode_transaksi']));
    BarisDetail('Tanggal', Esc(UtcKeLokal($DataTransaksi['datetime_transaksi'], 'd/m/Y H:i T')));
    BarisDetail('Biaya Operasional', Esc($DataTransaksi['nama_biaya_operasional']));
    BarisDetail('Supplier / Vendor', trim((string)$DataTransaksi['nama_supplier']) === '' ? '-' : Esc($DataTransaksi['nama_supplier']));
    BarisDetail('Total Transaksi', TampilJumlahKas($DataTransaksi['jumlah']));
    BarisDetail('Sudah Dibayar', TampilJumlahKas($DataTransaksi['pembayaran']));
    BarisDetail('Status', LabelStatusOperasional($DataTransaksi));

    // Uang yang sudah dibayar kembali ke setiap kas
    $NamaKas = array_column(AmbilPembayaranOperasional($Conn, $id_transaksi), 'nama_kas', 'id_kas');
    unset($NamaKas['']);
    if (!empty($NamaKas)) {
        echo '<hr><h6 class="mb-3"><b>Jumlah Kas Setelah Dihapus</b></h6>';
        foreach ($NamaKas as $id_kas => $nama) {
            BarisDetail($nama, TampilJumlahKas(JumlahKas($Conn, (int)$id_kas, $id_transaksi)));
        }
    }
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    Rincian, pembayaran, catatan kas, dan tanggal temponya ikut terhapus dan tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus data tersebut?
</div>
