<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan akun
    $KodeIzin  = 'Update Akses Pengguna';
    $WajibCsrf = true;
    include "_ValidasiRequest.php";
    $DataAkses = AmbilDataWajib($Conn, 'akses', 'id_akses', 'Data akun');
    $id_akses  = (int)$DataAkses['id_akses'];

    // Validasi input, simpan identitas, lalu catat log
    try {
        SimpanIdentitasAkun($Conn, $id_akses);
    } catch (Throwable $e) {
        PesanErrorServer('Edit akun', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Akses', 'Edit Akses');
    PesanBerhasil('NotifikasiEditAkses');
?>
