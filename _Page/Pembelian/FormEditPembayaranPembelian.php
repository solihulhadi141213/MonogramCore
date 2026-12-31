<?php
    // Validasi izin lalu tampilkan form edit pembayaran
    $KodeIzin = 'Pembayaran Pembelian';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";
    [$DataPembelian, $DataBayar] = AmbilPembayaranWajib($Conn, 'AmbilPembelian');
    PeriksaPembayaranPembelian($DataPembelian);
    echo '<input type="hidden" name="id_transaksi_pembayaran" value="' . (int)$DataBayar['id_transaksi_pembayaran'] . '">';
    $DataPenjualan = $DataPembelian;
    include "../Penjualan/_FieldPembayaranPenjualan.php";
?>
