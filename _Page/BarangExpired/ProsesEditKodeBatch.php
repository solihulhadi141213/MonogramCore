<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Edit Kode Batch';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiKodeBatch.php";
    $id_barang_bacth = (int)AmbilDataWajib($Conn, 'barang_bacth', 'id_barang_bacth', 'Kode batch')['id_barang_bacth'];
    include "_InputKodeBatch.php";

    // Simpan data lalu catat log; stok barang tidak diubah
    try {
        $stmt = $Conn->prepare("UPDATE barang_bacth SET id_barang = ?, no_batch = ?, expired_date = ?, qty_batch = ?, reminder_date = ?, status = ? WHERE id_barang_bacth = ?");
        $stmt->bind_param("isssssi", $id_barang, $no_batch, $expired_date, $qty_batch, $reminder_date, $status, $id_barang_bacth);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        // Kode 1062: no batch yang sama baru saja disimpan pengguna lain
        if ($e->getCode() === 1062) {
            PesanGagal('No batch tersebut sudah terdaftar pada barang ini.');
        }
        PesanErrorServer('Edit kode batch', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Kode Batch', 'Edit Kode Batch');
    PesanBerhasil('NotifikasiEditKodeBatch', PeringatanStokBatch($Conn, $id_barang));
?>
