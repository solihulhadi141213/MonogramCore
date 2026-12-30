<?php
    // Validasi izin lalu tampilkan detail level beserta fitur bawaannya
    $KodeIzin = 'Daftar Entitas Akses';
    include "../Akses/_ValidasiRequest.php";
    $DataEntitas = AmbilDataWajib($Conn, 'akses_entitas', 'uuid_akses_entitas', 'Data level akses');
    BarisDetail('Nama Level', Esc($DataEntitas['akses']));
    BarisDetail('Keterangan', nl2br(Esc($DataEntitas['keterangan'])));
    echo '<div class="mb-2">Fitur Bawaan</div>';
    TampilDaftarFiturGulir($Conn, FiturEntitas($Conn, $DataEntitas['uuid_akses_entitas']));
?>
