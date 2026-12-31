<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Hapus Mutasi Kas';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiMutasiKas.php";
    $DataMutasi = AmbilMutasiWajib($Conn);
    WajibIjinSaldoAwal($Conn, $SessionIdAkses, $DataMutasi);

    // Hapus transaksi; catatan kas dan pembayaran ikut terhapus melalui relasi database
    try {
        $Conn->begin_transaction();
        KunciMutasi($Conn, $DataMutasi);
        $stmt = $Conn->prepare("DELETE FROM transaksi WHERE id_transaksi = ?");
        $stmt->bind_param("i", $DataMutasi['id_transaksi']);
        $stmt->execute();
        $stmt->close();
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Hapus mutasi kas', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Mutasi Kas', $DataMutasi['kategori_transaksi'] === 'Saldo Awal' ? 'Hapus Saldo Awal Kas' : 'Hapus Mutasi Kas');
    PesanBerhasil('NotifikasiHapusMutasiKas');
?>
