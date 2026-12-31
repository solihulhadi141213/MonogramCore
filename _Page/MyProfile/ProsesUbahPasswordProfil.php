<?php
    // Validasi sesi dan token CSRF; akun yang diubah selalu milik pengguna yang sedang login
    $KodeIzin  = null;
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $id_akses = (int)$SessionIdAkses;

    // Password lama wajib benar agar akun tidak dapat diambil alih dari perangkat yang ditinggal dalam keadaan login
    $password     = AmbilPasswordBaru();
    $passwordLama = is_string($_POST['password_lama'] ?? null) ? $_POST['password_lama'] : '';
    if (!VerifikasiPassword($passwordLama, AmbilBaris($Conn, 'akses', 'id_akses', (string)$id_akses)['password'])) {
        PesanGagal('Password lama tidak sesuai.');
    }

    // Simpan password baru dalam bentuk hash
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
