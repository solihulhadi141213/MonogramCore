<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Pembayaran Transaksi Operasional';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    [$DataTransaksi, $DataBayar] = AmbilPembayaranWajib($Conn);
    $id_transaksi = (int)$DataTransaksi['id_transaksi'];
    $tempo        = InputTempoBaru($DataTransaksi, (int)$DataTransaksi['selisih'] + (int)$DataBayar['nominal']);
    $namaAkses    = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    // Hapus pembayaran lalu perbarui status transaksi; catatan kasnya ikut terhapus melalui relasi database
    try {
        $Conn->begin_transaction();
        KunciOperasional($Conn, $id_transaksi, [$DataBayar['id_kas']]);
        $stmt = $Conn->prepare("DELETE FROM transaksi_pembayaran WHERE id_transaksi_pembayaran = ?");
        $stmt->bind_param("i", $DataBayar['id_transaksi_pembayaran']);
        $stmt->execute();
        $stmt->close();
        PerbaruiStatusOperasional($Conn, $DataTransaksi, $tempo, $SessionIdAkses, $namaAkses);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Hapus pembayaran operasional', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Transaksi Operasional', 'Hapus Pembayaran Operasional');
    PesanBerhasil('NotifikasiHapusPembayaranOperasional');
?>
