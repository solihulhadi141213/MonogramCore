<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Delete Entitas Akses';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $DataEntitas = AmbilDataWajib($Conn, 'akses_entitas', 'uuid_akses_entitas', 'Data level akses');

    // Hapus level; fitur bawaannya ikut terhapus melalui relasi database
    try {
        $stmt = $Conn->prepare("DELETE FROM akses_entitas WHERE uuid_akses_entitas = ?");
        $stmt->bind_param("s", $DataEntitas['uuid_akses_entitas']);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        PesanErrorServer('Hapus level akses', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Entitas Akses', 'Hapus Entitas Akses');
    PesanBerhasil('NotifikasiHapusAksesEntitas');
?>
