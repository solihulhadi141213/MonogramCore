<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Hapus Penjualan';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    $DataPenjualan = AmbilPenjualanWajib($Conn);
    $id_transaksi  = (int)$DataPenjualan['id_transaksi'];
    PeriksaHapusPenjualan($Conn, $DataPenjualan);

    // Kembalikan stok lalu hapus transaksi; rincian, PPN, pembayaran, kas, dan tempo ikut terhapus melalui relasi database
    try {
        $rincian   = AmbilRincianPenjualan($Conn, $id_transaksi);
        $daftarKas = array_column(AmbilPembayaranOperasional($Conn, $id_transaksi), 'id_kas');
        $Conn->begin_transaction();
        KunciPenjualan($Conn, $id_transaksi, $daftarKas, $rincian);
        $gagal = UbahStok($Conn, PerubahanStok($rincian, 1));
        if (!empty($gagal)) {
            $Conn->rollback();
            PesanGagal(implode(' ', $gagal));
        }
        $stmt = $Conn->prepare("DELETE FROM transaksi WHERE id_transaksi = ?");
        $stmt->bind_param("i", $id_transaksi);
        $stmt->execute();
        $stmt->close();
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Hapus penjualan', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Penjualan', 'Hapus Penjualan');
    PesanBerhasil('NotifikasiHapusPenjualan');
?>
