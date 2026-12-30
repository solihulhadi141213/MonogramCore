<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan akun
    $KodeIzin  = 'Update Akses Pengguna';
    $WajibCsrf = true;
    include "_ValidasiRequest.php";
    $DataAkses = AmbilDataWajib($Conn, 'akses', 'id_akses', 'Data akun');
    $id_akses  = (int)$DataAkses['id_akses'];

    // Validasi dan ganti foto, lalu catat log
    try {
        GantiFotoAkun($Conn, $DataAkses);
    } catch (Throwable $e) {
        PesanErrorServer('Ubah foto akun', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Akses', 'Ubah Foto Akses');
    PesanBerhasil('NotifikasiUbahFotoAkses');
?>
