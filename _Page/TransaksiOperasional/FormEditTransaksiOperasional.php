<?php
    // Validasi izin lalu tampilkan form edit transaksi operasional
    $KodeIzin = 'Edit Transaksi Operasional';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    $DataTransaksi = AmbilOperasionalWajib($Conn);
    $id_transaksi  = (int)$DataTransaksi['id_transaksi'];
    $DaftarBayar   = AmbilPembayaranOperasional($Conn, $id_transaksi);
    echo '<input type="hidden" name="id_transaksi" value="' . $id_transaksi . '">';
    echo '<input type="hidden" name="versi" value="' . VersiOperasional($Conn, $id_transaksi) . '">';
    BarisDetail('Kode', Esc($DataTransaksi['kode_transaksi']));
    include "_FieldTransaksiOperasional.php";
?>
