<?php
    // Validasi izin lalu tampilkan form password baru
    $KodeIzin = 'Update Akses Pengguna';
    include "_ValidasiRequest.php";
    $DataAkses = AmbilDataWajib($Conn, 'akses', 'id_akses', 'Data akun');
    echo '<input type="hidden" name="id_akses" value="' . (int)$DataAkses['id_akses'] . '">';
    BarisDetail('Nama Lengkap', Esc($DataAkses['nama_akses']));
    echo '<hr>';
    FieldPasswordAkun('Ubah');
?>
