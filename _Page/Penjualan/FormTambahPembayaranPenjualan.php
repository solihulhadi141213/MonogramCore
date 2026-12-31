<?php
    // Validasi izin lalu tampilkan form tambah pembayaran
    $KodeIzin = 'Pembayaran Penjualan';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    $DataPenjualan = AmbilPenjualanWajib($Conn);
    $DataBayar     = null;
    if ($DataPenjualan['status'] === 'Lunas') {
        PesanGagal('Transaksi ini sudah lunas.');
    }
    echo '<input type="hidden" name="id_transaksi" value="' . (int)$DataPenjualan['id_transaksi'] . '">';
    include "_FieldPembayaranPenjualan.php";
?>
