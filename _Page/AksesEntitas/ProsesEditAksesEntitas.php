<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Update Entitas Akses';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $DataEntitas        = AmbilDataWajib($Conn, 'akses_entitas', 'uuid_akses_entitas', 'Data level akses');
    $uuid_akses_entitas = $DataEntitas['uuid_akses_entitas'];
    include "_InputEntitas.php";

    // Perbarui level, nama level pada akun terkait, dan fitur bawaan dalam satu transaksi
    $Conn->begin_transaction();
    try {
        $stmt = $Conn->prepare("UPDATE akses_entitas SET akses = ?, keterangan = ? WHERE uuid_akses_entitas = ?");
        $stmt->bind_param("sss", $akses, $keterangan, $uuid_akses_entitas);
        $stmt->execute();
        $stmt->close();
        $stmt = $Conn->prepare("UPDATE akses SET akses = ? WHERE akses = ?");
        $stmt->bind_param("ss", $akses, $DataEntitas['akses']);
        $stmt->execute();
        $stmt->close();
        if ($DaftarFitur !== null) {
            GantiFiturEntitas($Conn, $uuid_akses_entitas, $DaftarFitur);
        }
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Edit level akses', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Entitas Akses', 'Edit Entitas Akses');
    PesanBerhasil('NotifikasiEditAksesEntitas');
?>
