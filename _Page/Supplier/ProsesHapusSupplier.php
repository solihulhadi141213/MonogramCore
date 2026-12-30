<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Hapus Supplier';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $DataSupplier = AmbilDataWajib($Conn, 'supplier', 'id_supplier', 'Data supplier');

    // Hapus supplier; transaksi terkait tetap ada dan id_supplier-nya dikosongkan oleh relasi database
    try {
        $stmt = $Conn->prepare("DELETE FROM supplier WHERE id_supplier = ?");
        $stmt->bind_param("i", $DataSupplier['id_supplier']);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        PesanErrorServer('Hapus supplier', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Supplier', 'Hapus Supplier');
    PesanBerhasil('NotifikasiHapusSupplier');
?>
