<?php
    // Validasi izin lalu tampilkan form berisi data biaya operasional saat ini
    $KodeIzin = 'Edit Biaya Operasional';
    include "../Akses/_ValidasiRequest.php";
    $DataBiayaOperasional = AmbilDataWajib($Conn, 'biaya_operasional', 'id_biaya_operasional', 'Biaya operasional');
    echo '<input type="hidden" name="id_biaya_operasional" value="' . (int)$DataBiayaOperasional['id_biaya_operasional'] . '">';
    include "_FieldBiayaOperasional.php";
?>
