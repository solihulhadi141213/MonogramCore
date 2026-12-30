<?php
    // Validasi izin lalu tampilkan form berisi data supplier saat ini
    $KodeIzin = 'Edit Supplier';
    include "../Akses/_ValidasiRequest.php";
    $DataSupplier = AmbilDataWajib($Conn, 'supplier', 'id_supplier', 'Data supplier');
    echo '<input type="hidden" name="id_supplier" value="' . (int)$DataSupplier['id_supplier'] . '">';
    include "_FieldSupplier.php";
?>
