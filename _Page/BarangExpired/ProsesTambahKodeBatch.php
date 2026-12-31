<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Tambah Kode Batch';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiKodeBatch.php";
    $id_barang_bacth = 0;
    include "_InputKodeBatch.php";

    // Simpan data lalu catat log; stok barang tidak diubah
    try {
        $stmt = $Conn->prepare("INSERT INTO barang_bacth (id_barang, no_batch, expired_date, qty_batch, reminder_date, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $id_barang, $no_batch, $expired_date, $qty_batch, $reminder_date, $status);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        // Kode 1062: no batch yang sama baru saja disimpan pengguna lain
        if ($e->getCode() === 1062) {
            PesanGagal('No batch tersebut sudah terdaftar pada barang ini.');
        }
        PesanErrorServer('Tambah kode batch', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Kode Batch', 'Input Kode Batch');
    PesanBerhasil('NotifikasiTambahKodeBatch', PeringatanStokBatch($Conn, $id_barang));
?>
