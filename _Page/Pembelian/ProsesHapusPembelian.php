<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Hapus Pembelian';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";
    $DataPembelian = AmbilPembelianWajib($Conn);
    $id_transaksi  = (int)$DataPembelian['id_transaksi'];
    PeriksaUbahPembelian($Conn, $DataPembelian, 'dihapus');

    // Tarik stok dan nilainya dari harga pokok, lalu hapus transaksi; rincian, PPN, pembayaran, kas, dan tempo ikut terhapus melalui relasi database
    try {
        $rincian   = AmbilRincianPenjualan($Conn, $id_transaksi);
        $daftarKas = array_column(AmbilPembayaranOperasional($Conn, $id_transaksi), 'id_kas');
        $Conn->begin_transaction();
        KunciPenjualan($Conn, $id_transaksi, $daftarKas, $rincian);
        UbahHargaPokok($Conn, $rincian, []);
        TarikStokPembelian($Conn, PerubahanStok($rincian, -1));
        $stmt = $Conn->prepare("DELETE FROM transaksi WHERE id_transaksi = ?");
        $stmt->bind_param("i", $id_transaksi);
        $stmt->execute();
        $stmt->close();
        HapusBatchKosong($Conn, array_column($rincian, 'id_barang_bacth'));
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Hapus pembelian', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Pembelian', 'Hapus Pembelian');
    PesanBerhasil('NotifikasiHapusPembelian');
?>
