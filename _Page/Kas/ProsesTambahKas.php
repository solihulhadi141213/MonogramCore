<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Tambah Kas';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $id_kas = 0;
    include "_InputKas.php";

    // Simpan kas baru lalu catat log
    try {
        $stmt = $Conn->prepare("INSERT INTO kas (nama_kas, rekening_bank, rekening_no, rekening_an) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $nama_kas, $rekening_bank, $rekening_no, $rekening_an);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        PesanErrorServer('Tambah kas', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Kas', 'Input Kas');
    PesanBerhasil('NotifikasiTambahKas');
?>
