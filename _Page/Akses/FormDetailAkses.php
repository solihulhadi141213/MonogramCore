<?php
    // Validasi izin lalu tampilkan detail akun
    $KodeIzin = 'Daftar Akses Pengguna';
    include "_ValidasiRequest.php";
    $DataAkses = AmbilDataWajib($Conn, 'akses', 'id_akses', 'Data akun');
    TampilFotoAkun($DataAkses['image_akses']);
    echo '<hr>';
    BarisDetail('Nama Lengkap', Esc($DataAkses['nama_akses']));
    BarisDetail('Nomor Kontak', Esc($DataAkses['kontak_akses'] ?: '-'));
    BarisDetail('Alamat Email', Esc($DataAkses['email_akses']));
    BarisDetail('Level Akses', Esc($DataAkses['akses']));
    BarisDetail('Izin Akses', count(FiturAkun($Conn, (int)$DataAkses['id_akses'])) . ' Fitur');
    BarisDetail('Terdaftar', Esc(UtcKeLokal($DataAkses['datetime_daftar'], 'd/m/Y H:i T')));
    BarisDetail('Diperbarui', Esc(UtcKeLokal($DataAkses['datetime_update'], 'd/m/Y H:i T')));
?>
