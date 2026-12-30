<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan akun
    $KodeIzin  = 'Update Akses Pengguna';
    $WajibCsrf = true;
    include "_ValidasiRequest.php";
    $DataAkses = AmbilDataWajib($Conn, 'akses', 'id_akses', 'Data akun');
    $id_akses  = (int)$DataAkses['id_akses'];

    // Validasi password, simpan dalam bentuk hash, lalu catat log
    $password = AmbilPasswordBaru();
    try {
        $Simpan = SimpanPasswordAkses($Conn, $id_akses, $password);
    } catch (Throwable $e) {
        PesanErrorServer('Ubah password akun', $e);
    }
    if (!$Simpan) {
        PesanGagal('Terjadi kesalahan pada saat menyimpan password.');
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Akses', 'Ubah Password Akses');
    PesanBerhasil('NotifikasiUbahPassword');
?>
