<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan akun
    $KodeIzin  = 'Delete Akses Pengguna';
    $WajibCsrf = true;
    include "_ValidasiRequest.php";
    $DataAkses = AmbilDataWajib($Conn, 'akses', 'id_akses', 'Data akun');
    $id_akses  = (int)$DataAkses['id_akses'];
    if ($id_akses === (int)$SessionIdAkses) {
        PesanGagal('Akun yang sedang anda gunakan tidak dapat dihapus.');
    }

    // Hapus akun; izin, sesi, dan lognya ikut terhapus melalui relasi database
    try {
        $stmt = $Conn->prepare("DELETE FROM akses WHERE id_akses = ?");
        $stmt->bind_param("i", $id_akses);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        PesanErrorServer('Hapus akun', $e);
    }
    HapusFotoAkun($DataAkses['image_akses']);
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Akses', 'Hapus Akses');
    PesanBerhasil('NotifikasiHapusAkses');
?>
