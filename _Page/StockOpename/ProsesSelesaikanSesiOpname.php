<?php
    // Validasi sesi, izin, dan token CSRF, lalu kunci sesi tanpa mengubah stok barang
    $KodeIzin  = 'Selesaikan Stok Opname';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    $DataSesi = AmbilSesiWajib($Conn);
    WajibSesiBerjalan($DataSesi);
    SimpanSesi($Conn, $SessionIdAkses, (int)$DataSesi['id_stok_opename'], $DataSesi['tanggal'], 1);
    PesanBerhasil('NotifikasiSelesaikanSesiOpname');
?>
