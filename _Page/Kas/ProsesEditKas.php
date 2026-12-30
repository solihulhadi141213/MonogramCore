<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Edit Kas';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $DataKas = AmbilDataWajib($Conn, 'kas', 'id_kas', 'Data kas');
    $id_kas  = (int)$DataKas['id_kas'];
    include "_InputKas.php";

    // Perbarui data kas lalu catat log
    try {
        $stmt = $Conn->prepare("UPDATE kas SET nama_kas = ?, rekening_bank = ?, rekening_no = ?, rekening_an = ? WHERE id_kas = ?");
        $stmt->bind_param("ssssi", $nama_kas, $rekening_bank, $rekening_no, $rekening_an, $id_kas);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        PesanErrorServer('Edit kas', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Kas', 'Edit Kas');
    PesanBerhasil('NotifikasiEditKas');
?>
