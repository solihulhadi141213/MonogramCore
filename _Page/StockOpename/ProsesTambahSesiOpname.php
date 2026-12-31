<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Tambah Stok Opname';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    $tanggal = BacaTanggal($_POST['tanggal'] ?? null);
    if ($tanggal === null) {
        PesanGagal('Tanggal wajib diisi dengan benar.');
    }

    // Kunci bernama mencegah dua pengguna membuat sesi berjalan secara bersamaan
    $berjalan = null;
    try {
        if ((int)$Conn->query("SELECT GET_LOCK(CONCAT(DATABASE(), '.stok_opename'), 5) AS kunci")->fetch_assoc()['kunci'] !== 1) {
            PesanGagal('Pengguna lain sedang membuat sesi stok opname. Silakan coba kembali.');
        }
        $berjalan = $Conn->query("SELECT tanggal FROM stok_opename WHERE status = 0 ORDER BY id_stok_opename DESC LIMIT 1")->fetch_assoc();
        if (empty($berjalan)) {
            $stmt = $Conn->prepare("INSERT INTO stok_opename (tanggal, status) VALUES (?, 0)");
            $stmt->bind_param("s", $tanggal);
            $stmt->execute();
            $stmt->close();
        }
        $Conn->query("DO RELEASE_LOCK(CONCAT(DATABASE(), '.stok_opename'))");
    } catch (Throwable $e) {
        PesanErrorServer('Tambah sesi stok opname', $e);
    }
    if (!empty($berjalan)) {
        PesanGagal('Sesi stok opname tanggal ' . TampilTanggal($berjalan['tanggal']) . ' masih dalam pengerjaan. Selesaikan atau hapus sesi tersebut terlebih dahulu.');
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Stok Opname', 'Input Sesi Stok Opname');
    PesanBerhasil('NotifikasiTambahSesiOpname');
?>
