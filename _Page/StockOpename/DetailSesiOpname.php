<?php
    // Menampilkan informasi sesi pada halaman rincian
    $KodeIzin = 'Detail Stok Opname';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    $DataSesi = AmbilSesiWajib($Conn);
    include "_RingkasanSesiOpname.php";
?>
