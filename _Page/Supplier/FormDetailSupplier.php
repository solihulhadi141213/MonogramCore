<?php
    // Validasi izin lalu tampilkan detail supplier; input tersembunyi dipakai tombol Selengkapnya
    $KodeIzin = 'Detail Supplier';
    include "../Akses/_ValidasiRequest.php";
    $DataSupplier = AmbilDataWajib($Conn, 'supplier', 'id_supplier', 'Data supplier');
    echo '<input type="hidden" name="id" value="' . (int)$DataSupplier['id_supplier'] . '">';
    include "_RingkasanSupplier.php";
?>
