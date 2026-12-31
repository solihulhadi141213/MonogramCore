<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Hapus Kas';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKas.php";
    $DataKas = AmbilDataWajib($Conn, 'kas', 'id_kas', 'Data kas');
    $PesanDipakai = 'Kas ini sudah dipakai pada transaksi sehingga tidak dapat dihapus.';
    if (JumlahTransaksiKas($Conn, (int)$DataKas['id_kas']) > 0) {
        PesanGagal($PesanDipakai);
    }

    // Hapus kas lalu catat log
    try {
        $stmt = $Conn->prepare("DELETE FROM kas WHERE id_kas = ?");
        $stmt->bind_param("i", $DataKas['id_kas']);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        // Kode 1451: kas baru saja dipakai oleh transaksi lain
        if ($e->getCode() === 1451) {
            PesanGagal($PesanDipakai);
        }
        PesanErrorServer('Hapus kas', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Kas', 'Hapus Kas');
    PesanBerhasil('NotifikasiHapusKas');
?>
