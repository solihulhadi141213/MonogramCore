<?php
    // Validasi izin lalu tampilkan form tambah pembayaran
    $KodeIzin = 'Pembayaran Pembelian';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";
    $DataPembelian = AmbilPembelianDibayar($Conn);
    $DataBayar     = null;
    if ($DataPembelian['status'] === 'Lunas') {
        PesanGagal('Transaksi ini sudah lunas.');
    }
    echo '<input type="hidden" name="id_transaksi" value="' . (int)$DataPembelian['id_transaksi'] . '">';
    $DataPenjualan = $DataPembelian;
    include "../Penjualan/_FieldPembayaranPenjualan.php";
?>
