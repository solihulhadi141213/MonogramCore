<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Edit Supplier';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $DataSupplier = AmbilDataWajib($Conn, 'supplier', 'id_supplier', 'Data supplier');
    $id_supplier  = (int)$DataSupplier['id_supplier'];
    include "_InputSupplier.php";

    // Perbarui seluruh kolom supplier lalu catat log
    try {
        $stmt = $Conn->prepare("UPDATE supplier SET " . implode(' = ?, ', array_keys(KOLOM_SUPPLIER)) . " = ? WHERE id_supplier = ?");
        $nilai   = array_values($DataInput);
        $nilai[] = $id_supplier;
        $stmt->bind_param("sssssssi", ...$nilai);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        PesanErrorServer('Edit supplier', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Supplier', 'Edit Supplier');
    PesanBerhasil('NotifikasiEditSupplier');
?>
