<?php
    // Validasi izin lalu tampilkan detail biaya operasional
    $KodeIzin = 'Detail Biaya Operasional';
    include "../Akses/_ValidasiRequest.php";
    $DataBiayaOperasional = AmbilDataWajib($Conn, 'biaya_operasional', 'id_biaya_operasional', 'Biaya operasional');
    include "_RingkasanBiayaOperasional.php";
?>
