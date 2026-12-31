<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Hapus Diskon';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $DataDiskon = AmbilDataWajib($Conn, 'barang_diskon', 'id_barang_diskon', 'Diskon');

    // Hapus data lalu catat log
    try {
        $stmt = $Conn->prepare("DELETE FROM barang_diskon WHERE id_barang_diskon = ?");
        $stmt->bind_param("i", $DataDiskon['id_barang_diskon']);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        PesanErrorServer('Hapus diskon', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Diskon', 'Hapus Diskon');
    PesanBerhasil('NotifikasiHapusDiskon');
?>
