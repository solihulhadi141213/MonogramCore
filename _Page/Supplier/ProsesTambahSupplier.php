<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Tambah Supplier';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $id_supplier = 0;
    include "_InputSupplier.php";

    // Simpan supplier baru lalu catat log
    try {
        SimpanSupplier($Conn, $DataInput);
    } catch (Throwable $e) {
        PesanErrorServer('Tambah supplier', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Supplier', 'Input Supplier');
    PesanBerhasil('NotifikasiTambahSupplier');
?>
