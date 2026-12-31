<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Hapus Kode Batch';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $DataBatch = AmbilDataWajib($Conn, 'barang_bacth', 'id_barang_bacth', 'Kode batch');

    // Hapus data lalu catat log; stok barang tidak diubah
    try {
        $stmt = $Conn->prepare("DELETE FROM barang_bacth WHERE id_barang_bacth = ?");
        $stmt->bind_param("i", $DataBatch['id_barang_bacth']);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        PesanErrorServer('Hapus kode batch', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Kode Batch', 'Hapus Kode Batch');
    PesanBerhasil('NotifikasiHapusKodeBatch');
?>
