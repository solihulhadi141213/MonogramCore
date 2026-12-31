<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Tambah Biaya Operasional';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $id_biaya_operasional = 0;
    include "_InputBiayaOperasional.php";

    // Simpan data lalu catat log
    try {
        $stmt = $Conn->prepare("INSERT INTO biaya_operasional (nama_biaya_operasional, kategori_biaya_operasional, deskripsi_biaya_operasional) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $nama_biaya_operasional, $kategori_biaya_operasional, $deskripsi_biaya_operasional);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        // Kode 1062: nama yang sama baru saja disimpan pengguna lain
        if ($e->getCode() === 1062) {
            PesanGagal('Biaya operasional tersebut sudah terdaftar.');
        }
        PesanErrorServer('Tambah biaya operasional', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Biaya Operasional', 'Input Biaya Operasional');
    PesanBerhasil('NotifikasiTambahBiayaOperasional');
?>
