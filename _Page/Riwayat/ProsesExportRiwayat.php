<?php
    // Export seluruh riwayat sebuah data ke Excel
    $WajibCsrf = true;
    include "_MuatRiwayat.php";
    include "../Barang/_FungsiExcel.php";
    KirimExportRiwayat($Conn, $Riwayat, $NamaTab);
?>
