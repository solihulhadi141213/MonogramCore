<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Hapus Kas';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $DataKas = AmbilDataWajib($Conn, 'kas', 'id_kas', 'Data kas');

    // Hapus kas lalu catat log
    try {
        $stmt = $Conn->prepare("DELETE FROM kas WHERE id_kas = ?");
        $stmt->bind_param("i", $DataKas['id_kas']);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        PesanErrorServer('Hapus kas', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Kas', 'Hapus Kas');
    PesanBerhasil('NotifikasiHapusKas');
?>
