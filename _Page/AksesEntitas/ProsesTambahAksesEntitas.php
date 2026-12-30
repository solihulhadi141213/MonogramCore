<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Creat Entitas Akses';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $uuid_akses_entitas = bin2hex(random_bytes(16));
    include "_InputEntitas.php";

    // Simpan level beserta fitur bawaannya dalam satu transaksi
    $Conn->begin_transaction();
    try {
        $stmt = $Conn->prepare("INSERT INTO akses_entitas (uuid_akses_entitas, akses, keterangan) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $uuid_akses_entitas, $akses, $keterangan);
        $stmt->execute();
        $stmt->close();
        if ($DaftarFitur !== null) {
            GantiFiturEntitas($Conn, $uuid_akses_entitas, $DaftarFitur);
        }
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Tambah level akses', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Entitas Akses', 'Input Entitas Akses');
    PesanBerhasil('NotifikasiTambahAksesEntitas');
?>
