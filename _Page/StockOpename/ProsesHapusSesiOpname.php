<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Hapus Stok Opname';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $DataSesi = AmbilDataWajib($Conn, 'stok_opename', 'id_stok_opename', 'Sesi stok opname');

    // Rincian ikut terhapus oleh relasi database; stok barang tidak diubah
    try {
        $stmt = $Conn->prepare("DELETE FROM stok_opename WHERE id_stok_opename = ?");
        $stmt->bind_param("i", $DataSesi['id_stok_opename']);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        PesanErrorServer('Hapus sesi stok opname', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Stok Opname', 'Hapus Sesi Stok Opname');
    PesanBerhasil('NotifikasiHapusSesiOpname');
?>
