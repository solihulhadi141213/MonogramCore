<?php
    // Validasi izin lalu tampilkan checklist izin akun
    $KodeIzin = 'Ijin Akses Pengguna';
    include "_ValidasiRequest.php";
    $DataAkses = AmbilDataWajib($Conn, 'akses', 'id_akses', 'Data akun');
    echo '<input type="hidden" name="id_akses" value="' . (int)$DataAkses['id_akses'] . '">';
    BarisDetail('Nama Lengkap', Esc($DataAkses['nama_akses']));
    BarisDetail('Level Akses', Esc($DataAkses['akses']));
    TampilDaftarFiturGulir($Conn, FiturAkun($Conn, (int)$DataAkses['id_akses']), 'Izin');
?>
