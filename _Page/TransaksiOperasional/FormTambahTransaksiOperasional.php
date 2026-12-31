<?php
    // Validasi izin lalu tampilkan form tambah transaksi operasional
    $KodeIzin = 'Tambah Transaksi Operasional';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    $DataTransaksi = null;
    $DaftarBayar   = [];
    include "_FieldTransaksiOperasional.php";
?>
