<?php
    // Validasi izin lalu tampilkan form identitas akun
    $KodeIzin = 'Update Akses Pengguna';
    include "_ValidasiRequest.php";
    $DataAkses = AmbilDataWajib($Conn, 'akses', 'id_akses', 'Data akun');
    echo '<input type="hidden" name="id_akses" value="' . (int)$DataAkses['id_akses'] . '">';
    FieldIdentitasAkun('Edit', $DataAkses);
?>
