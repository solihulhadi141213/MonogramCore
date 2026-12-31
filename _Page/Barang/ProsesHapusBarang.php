<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Hapus Barang';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiBarang.php";
    $DataBarang = AmbilDataWajib($Conn, 'barang', 'id_barang', 'Barang');
    $id_barang  = (int)$DataBarang['id_barang'];

    // Hapus barang; data turunannya ikut terhapus oleh relasi database, rincian transaksi tetap disimpan
    try {
        $stmt = $Conn->prepare("SELECT file_foto FROM barang_foto WHERE id_barang = ?");
        $stmt->bind_param("i", $id_barang);
        $stmt->execute();
        $daftarFoto = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'file_foto');
        $stmt->close();
        $stmt = $Conn->prepare("DELETE FROM barang WHERE id_barang = ?");
        $stmt->bind_param("i", $id_barang);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        PesanErrorServer('Hapus barang', $e);
    }

    // File foto dihapus setelah database berhasil diperbarui
    foreach ($daftarFoto as $file) {
        HapusFotoBarang($file);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Barang', 'Hapus Barang');
    PesanBerhasil('NotifikasiHapusBarang');
?>
