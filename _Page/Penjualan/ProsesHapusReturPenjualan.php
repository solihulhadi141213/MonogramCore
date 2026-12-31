<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Retur Penjualan';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    [$DataRetur, $retur, $DataPenjualan] = AmbilReturWajib($Conn);
    $id_retur  = (int)$DataRetur['id_transaksi'];
    $namaAkses = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    // Tarik kembali stok, hapus retur beserta uang keluarnya, lalu pulihkan piutang penjualan asal
    try {
        $rincian   = AmbilRincianPenjualan($Conn, $id_retur);
        $daftarKas = array_column(AmbilPembayaranOperasional($Conn, $id_retur), 'id_kas');
        $Conn->begin_transaction();
        KunciPenjualan($Conn, $id_retur, $daftarKas, $rincian, (int)$DataPenjualan['id_transaksi']);
        $gagal = $retur['kondisi_barang'] === 'Layak Jual' ? UbahStok($Conn, PerubahanStok($rincian, -1)) : [];
        if (!empty($gagal)) {
            $Conn->rollback();
            PesanGagal('Retur tidak dapat dihapus karena barangnya sudah keluar lagi. ' . implode(' ', $gagal));
        }
        $stmt = $Conn->prepare("DELETE FROM transaksi WHERE id_transaksi = ?");
        $stmt->bind_param("i", $id_retur);
        $stmt->execute();
        $stmt->close();
        if ($retur['potong_piutang'] > 0) {
            // Penjualan dibaca ulang setelah dikunci agar pembayarannya yang terbaru ikut dihitung
            PerbaruiStatusPenjualan($Conn, AmbilPenjualan($Conn, (int)$DataPenjualan['id_transaksi']), null, $SessionIdAkses, $namaAkses);
        }
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Hapus retur penjualan', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Penjualan', 'Hapus Retur Penjualan');
    PesanBerhasil('NotifikasiHapusReturPenjualan');
?>
