<?php
    // Validasi izin, token, dan isian supplier baru dari form pembelian; aturannya sama dengan menu Supplier
    $KodeIzin  = 'Tambah Supplier';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $id_supplier = 0;
    include "../Supplier/_InputSupplier.php";
    try {
        SimpanSupplier($Conn, $DataInput);
        $id_supplier = (int)$Conn->insert_id;
    } catch (Throwable $e) {
        PesanErrorServer('Supplier baru dari pembelian', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Supplier', 'Input Supplier');

    // ID dan nama dikirim agar supplier baru langsung terpilih
    PesanBerhasil('NotifikasiSupplierPembelian', json_encode(['id' => $id_supplier, 'text' => $DataInput['nama_supplier']]));
?>
