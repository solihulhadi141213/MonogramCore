<?php
    // Validasi sesi dan token CSRF; akun yang diubah selalu milik pengguna yang sedang login
    $KodeIzin  = null;
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $id_akses = (int)$SessionIdAkses;

    // Validasi password lalu simpan dalam bentuk hash
    $password = AmbilPasswordBaru();
    try {
        $Simpan = SimpanPasswordAkses($Conn, $id_akses, $password);
    } catch (Throwable $e) {
        PesanErrorServer('Ubah password profil', $e);
    }
    if (!$Simpan) {
        PesanGagal('Terjadi kesalahan pada saat menyimpan password.');
    }

    // Catat log dan siapkan notifikasi yang tampil setelah halaman dimuat ulang
    addLog($Conn, $id_akses, WaktuUtc(), 'Profil', 'Ubah Password');
    $_SESSION['NotifikasiSwal'] = 'Ubah Password Berhasil';
    PesanBerhasil('NotifikasiUbahPasswordProfil');
?>
