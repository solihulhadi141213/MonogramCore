<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Hapus Transaksi Operasional';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    $DataTransaksi = AmbilOperasionalWajib($Conn);
    $id_transaksi  = (int)$DataTransaksi['id_transaksi'];

    // Hapus transaksi; rincian, pembayaran, catatan kas, dan tempo ikut terhapus melalui relasi database
    try {
        $daftarKas = array_column(AmbilPembayaranOperasional($Conn, $id_transaksi), 'id_kas');
        $Conn->begin_transaction();
        KunciOperasional($Conn, $id_transaksi, $daftarKas);
        $stmt = $Conn->prepare("DELETE FROM transaksi WHERE id_transaksi = ?");
        $stmt->bind_param("i", $id_transaksi);
        $stmt->execute();
        $stmt->close();
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Hapus transaksi operasional', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Transaksi Operasional', 'Hapus Transaksi Operasional');
    PesanBerhasil('NotifikasiHapusTransaksiOperasional');
?>
