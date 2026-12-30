<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan akun
    $KodeIzin  = 'Ijin Akses Pengguna';
    $WajibCsrf = true;
    include "_ValidasiRequest.php";
    $DataAkses = AmbilDataWajib($Conn, 'akses', 'id_akses', 'Data akun');
    $id_akses  = (int)$DataAkses['id_akses'];
    $level     = AmbilLevelDipilih($Conn);

    // Ganti level dan seluruh izin akun dalam satu transaksi
    $Conn->begin_transaction();
    try {
        $now  = WaktuUtc();
        $stmt = $Conn->prepare("UPDATE akses SET akses = ?, datetime_update = ? WHERE id_akses = ?");
        $stmt->bind_param("ssi", $level['akses'], $now, $id_akses);
        $stmt->execute();
        $stmt->close();
        GantiIzinAkun($Conn, $id_akses, FiturEntitas($Conn, $level['uuid_akses_entitas']));
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Ubah level akun', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Akses', 'Ubah Level Akses');
    PesanBerhasil('NotifikasiEditLevelAkses');
?>
