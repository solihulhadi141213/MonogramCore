<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Creat Fitur Akses';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $id_akses_fitur = 0;
    include "_InputFitur.php";

    // Simpan fitur baru lalu catat log
    try {
        $stmt = $Conn->prepare("INSERT INTO akses_fitur (kategori, nama, kode, keterangan) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $kategori, $nama, $kode, $keterangan);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        PesanErrorServer('Tambah fitur', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Fitur Akses', 'Input Fitur Akses');
    PesanBerhasil('NotifikasiTambahFitur');
?>
