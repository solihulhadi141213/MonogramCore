<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Edit Kategori Harga';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $DataKategoriHarga = AmbilDataWajib($Conn, 'barang_kategori_harga', 'id_barang_kategori_harga', 'Kategori harga');
    $id_barang_kategori_harga = (int)$DataKategoriHarga['id_barang_kategori_harga'];
    include "_InputKategoriHarga.php";

    // Simpan data lalu catat log
    try {
        $stmt = $Conn->prepare("UPDATE barang_kategori_harga SET kategori_harga = ?, keterangan = ? WHERE id_barang_kategori_harga = ?");
        $stmt->bind_param("ssi", $kategori_harga, $keterangan, $id_barang_kategori_harga);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        // Kode 1062: nama yang sama baru saja disimpan pengguna lain
        if ($e->getCode() === 1062) {
            PesanGagal('Kategori harga tersebut sudah terdaftar.');
        }
        PesanErrorServer('Edit kategori harga', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Kategori Harga', 'Edit Kategori Harga');
    PesanBerhasil('NotifikasiEditKategoriHarga');
?>
