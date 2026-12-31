<?php
    // Validasi izin lalu tampilkan ringkasan sesi; id dipakai tombol Lihat Selengkapnya
    $KodeIzin = 'Detail Stok Opname';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    $DataSesi = AmbilSesiWajib($Conn);
    echo '<input type="hidden" name="id_stok_opename" value="' . (int)$DataSesi['id_stok_opename'] . '">';
    include "_RingkasanSesiOpname.php";
?>
