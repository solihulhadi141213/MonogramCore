<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Retur Pembelian';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";
    [$DataRetur, $retur, $DataPembelian] = AmbilReturPembelianWajib($Conn);
    $id_retur  = (int)$DataRetur['id_transaksi'];
    $namaAkses = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    // Kembalikan stok dan nilainya ke harga pokok, hapus retur beserta uang masuknya, lalu pulihkan utang pembelian asal
    try {
        $rincian   = AmbilRincianPenjualan($Conn, $id_retur);
        $daftarKas = array_column(AmbilPembayaranOperasional($Conn, $id_retur), 'id_kas');
        $Conn->begin_transaction();
        KunciPenjualan($Conn, $id_retur, $daftarKas, $rincian, (int)$DataPembelian['id_transaksi']);
        UbahHargaPokok($Conn, [], $rincian);
        $gagal = UbahStok($Conn, PerubahanStok($rincian, 1));
        if (!empty($gagal)) {
            $Conn->rollback();
            PesanGagal('Retur tidak dapat dihapus. ' . implode(' ', $gagal));
        }
        $stmt = $Conn->prepare("DELETE FROM transaksi WHERE id_transaksi = ?");
        $stmt->bind_param("i", $id_retur);
        $stmt->execute();
        $stmt->close();
        if ($retur['potong_piutang'] > 0) {
            // Pembelian dibaca ulang setelah dikunci agar pembayarannya yang terbaru ikut dihitung
            PerbaruiStatusPenjualan($Conn, AmbilPembelian($Conn, (int)$DataPembelian['id_transaksi']), null, $SessionIdAkses, $namaAkses);
        }
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Hapus retur pembelian', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Pembelian', 'Hapus Retur Pembelian');
    PesanBerhasil('NotifikasiHapusReturPembelian');
?>
