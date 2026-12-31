<?php
    // Validasi izin lalu tampilkan rincian barang pada sesi
    $KodeIzin = 'Detail Stok Opname';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    [$DataSesi, $DataRincian] = AmbilRincianWajib($Conn);
    include "_RingkasanRincianOpname.php";
?>
