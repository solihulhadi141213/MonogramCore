<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Tambah Kategori Harga';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $id_barang_kategori_harga = 0;
    include "_InputKategoriHarga.php";

    // Simpan data lalu catat log
    try {
        $stmt = $Conn->prepare("INSERT INTO barang_kategori_harga (kategori_harga, keterangan) VALUES (?, ?)");
        $stmt->bind_param("ss", $kategori_harga, $keterangan);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        // Kode 1062: nama yang sama baru saja disimpan pengguna lain
        if ($e->getCode() === 1062) {
            PesanGagal('Kategori harga tersebut sudah terdaftar.');
        }
        PesanErrorServer('Tambah kategori harga', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Kategori Harga', 'Input Kategori Harga');
    PesanBerhasil('NotifikasiTambahKategoriHarga');
?>
