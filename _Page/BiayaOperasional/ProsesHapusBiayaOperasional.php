<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Hapus Biaya Operasional';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiBiayaOperasional.php";
    $DataBiayaOperasional = AmbilDataWajib($Conn, 'biaya_operasional', 'id_biaya_operasional', 'Biaya operasional');

    $id_biaya_operasional = (int)$DataBiayaOperasional['id_biaya_operasional'];

    // Salin nama terakhir ke transaksi lalu hapus biaya; relasi database mengosongkan id_biaya_operasional pada transaksi
    try {
        $Conn->begin_transaction();
        SalinNamaKeTransaksi($Conn, $id_biaya_operasional, KunciBiayaOperasional($Conn, $id_biaya_operasional));
        $stmt = $Conn->prepare("DELETE FROM biaya_operasional WHERE id_biaya_operasional = ?");
        $stmt->bind_param("i", $id_biaya_operasional);
        $stmt->execute();
        $stmt->close();
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Hapus biaya operasional', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Biaya Operasional', 'Hapus Biaya Operasional');
    PesanBerhasil('NotifikasiHapusBiayaOperasional');
?>
