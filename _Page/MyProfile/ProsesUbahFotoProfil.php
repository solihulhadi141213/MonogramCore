<?php
    // Validasi sesi dan token CSRF; akun yang diubah selalu milik pengguna yang sedang login
    $KodeIzin  = null;
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $id_akses = (int)$SessionIdAkses;

    // Validasi lalu ganti foto
    try {
        GantiFotoAkun($Conn, AmbilBaris($Conn, 'akses', 'id_akses', (string)$id_akses));
    } catch (Throwable $e) {
        PesanErrorServer('Ubah foto profil', $e);
    }

    // Catat log dan siapkan notifikasi yang tampil setelah halaman dimuat ulang
    addLog($Conn, $id_akses, WaktuUtc(), 'Profil', 'Ubah Foto');
    $_SESSION['NotifikasiSwal'] = 'Ubah Foto Profil Berhasil';
    PesanBerhasil('NotifikasiUbahFotoProfil');
?>
