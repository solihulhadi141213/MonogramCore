<?php
    // Export tabel rekap atau rincian satu periode
    $WajibCsrf = true;
    include "_MuatLaporan.php";
    include "../Barang/_FungsiExcel.php";
    if (($_POST['jenis'] ?? '') === 'Rekap') {
        KirimExportRekap($Conn, $Laporan);
    }
    KirimExportRincian($Conn, $Laporan);
?>
