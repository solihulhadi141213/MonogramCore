<?php
    // Validasi izin lalu tampilkan form edit pembayaran
    $KodeIzin = 'Pembayaran Penjualan';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    [$DataPenjualan, $DataBayar] = AmbilPembayaranWajib($Conn, 'AmbilPenjualan');
    echo '<input type="hidden" name="id_transaksi_pembayaran" value="' . (int)$DataBayar['id_transaksi_pembayaran'] . '">';
    include "_FieldPembayaranPenjualan.php";
?>
