<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Tambah Barang';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiBarang.php";
    $DataBarang     = null;
    $UbahHargaPokok = true;
    include "_InputBarang.php";

    // Simpan barang, harga jual, satuan multi, dan foto dalam satu transaksi lalu catat log
    $FotoBaru = PindahkanFotoBarang($FotoBaru);
    try {
        $Conn->begin_transaction();
        $stmt = $Conn->prepare("INSERT INTO barang (kode_barang, nama_barang, kategori_barang, deskripsi_barang, satuan_barang, harga_beli, stok_barang, stok_minimum) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssss", $kode_barang, $nama_barang, $kategori_barang, $deskripsi_barang, $satuan_barang, $harga_beli, $stok_barang, $stok_minimum);
        $stmt->execute();
        $stmt->close();
        $id_barang = (int)$Conn->insert_id;
        GantiHargaBarang($Conn, $id_barang, $DaftarHarga);
        GantiSatuanBarang($Conn, $id_barang, $DaftarSatuan);
        SimpanFotoBarang($Conn, $id_barang, $FotoBaru);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        // File yang sudah dipindahkan tidak lagi diperlukan
        foreach ($FotoBaru as $foto) {
            HapusFotoBarang($foto['file']);
        }
        // Kode 1062: kode barang yang sama baru saja disimpan pengguna lain
        if ($e->getCode() === 1062) {
            PesanGagal('Kode barang tersebut sudah terdaftar.');
        }
        PesanErrorServer('Tambah barang', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Barang', 'Input Barang');
    PesanBerhasil('NotifikasiTambahBarang');
?>
