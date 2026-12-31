<?php
    // Validasi izin lalu tampilkan form tambah mutasi kas
    $KodeIzin = 'Tambah Mutasi Kas';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiMutasiKas.php";
    $IjinSaldoAwal = IjinAksesSaya($Conn, $SessionIdAkses, 'Saldo Awal Kas') === 'Ada';
    include "_FieldMutasiKas.php";
?>
