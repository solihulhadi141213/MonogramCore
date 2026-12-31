<?php
    // Validasi izin lalu tampilkan form tambah pembayaran
    $KodeIzin = 'Pembayaran Transaksi Operasional';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    $DataTransaksi = AmbilOperasionalWajib($Conn);
    $DataBayar     = null;
    if ($DataTransaksi['status'] !== 'Utang') {
        PesanGagal('Transaksi ini sudah lunas.');
    }
    echo '<input type="hidden" name="id_transaksi" value="' . (int)$DataTransaksi['id_transaksi'] . '">';
    include "_FieldPembayaranOperasional.php";
?>
