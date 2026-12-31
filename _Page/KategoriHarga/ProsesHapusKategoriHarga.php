<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Hapus Kategori Harga';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $DataKategoriHarga = AmbilDataWajib($Conn, 'barang_kategori_harga', 'id_barang_kategori_harga', 'Kategori harga');

    // Hapus kategori harga; harga jual barang pada kategori ini ikut terhapus oleh relasi database
    try {
        $stmt = $Conn->prepare("DELETE FROM barang_kategori_harga WHERE id_barang_kategori_harga = ?");
        $stmt->bind_param("i", $DataKategoriHarga['id_barang_kategori_harga']);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        PesanErrorServer('Hapus kategori harga', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Kategori Harga', 'Hapus Kategori Harga');
    PesanBerhasil('NotifikasiHapusKategoriHarga');
?>