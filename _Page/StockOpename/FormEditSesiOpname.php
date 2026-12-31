<?php
    // Validasi izin lalu tampilkan form berisi data sesi saat ini
    $KodeIzin = 'Edit Stok Opname';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    $DataSesi = AmbilSesiWajib($Conn);
    WajibSesiBerjalan($DataSesi);
    $BolehSelesai = IjinAksesSaya($Conn, $SessionIdAkses, 'Selesaikan Stok Opname') === 'Ada';
    echo '<input type="hidden" name="id_stok_opename" value="' . (int)$DataSesi['id_stok_opename'] . '">';
    include "_FieldSesiOpname.php";
?>
