<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Delete Fitur Akses';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $DataFitur = AmbilDataWajib($Conn, 'akses_fitur', 'id_akses_fitur', 'Data fitur');

    // Hapus fitur; izin pengguna dan fitur bawaan level ikut terhapus melalui relasi database
    try {
        $stmt = $Conn->prepare("DELETE FROM akses_fitur WHERE id_akses_fitur = ?");
        $stmt->bind_param("i", $DataFitur['id_akses_fitur']);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        PesanErrorServer('Hapus fitur', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Fitur Akses', 'Hapus Fitur Akses');
    PesanBerhasil('NotifikasiHapusFitur');
?>
