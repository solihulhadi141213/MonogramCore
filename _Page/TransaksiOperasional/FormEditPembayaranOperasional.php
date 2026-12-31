<?php
    // Validasi izin lalu tampilkan form edit pembayaran
    $KodeIzin = 'Pembayaran Transaksi Operasional';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    [$DataTransaksi, $DataBayar] = AmbilPembayaranWajib($Conn);
    echo '<input type="hidden" name="id_transaksi_pembayaran" value="' . (int)$DataBayar['id_transaksi_pembayaran'] . '">';
    include "_FieldPembayaranOperasional.php";
?>
