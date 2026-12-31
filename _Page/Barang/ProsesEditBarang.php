<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Edit Barang';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiBarang.php";
    $DataBarang     = AmbilDataWajib($Conn, 'barang', 'id_barang', 'Barang');
    $id_barang      = (int)$DataBarang['id_barang'];
    $UbahHargaPokok = IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') === 'Ada';
    include "_InputBarang.php";

    // Simpan barang, harga jual, dan satuan multi dalam satu transaksi lalu catat log
    try {
        $Conn->begin_transaction();
        // Stok tidak ikut diperbarui karena hanya berubah melalui transaksi dan stok opname
        $stmt = $Conn->prepare("UPDATE barang SET kode_barang = ?, nama_barang = ?, kategori_barang = ?, deskripsi_barang = ?, satuan_barang = ?, harga_beli = ?, stok_minimum = ? WHERE id_barang = ?");
        $stmt->bind_param("sssssssi", $kode_barang, $nama_barang, $kategori_barang, $deskripsi_barang, $satuan_barang, $harga_beli, $stok_minimum, $id_barang);
        $stmt->execute();
        $stmt->close();
        GantiHargaBarang($Conn, $id_barang, $DaftarHarga);
        GantiSatuanBarang($Conn, $id_barang, $DaftarSatuan);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        // Kode 1062: kode barang yang sama baru saja disimpan pengguna lain
        if ($e->getCode() === 1062) {
            PesanGagal('Kode barang tersebut sudah terdaftar.');
        }
        PesanErrorServer('Edit barang', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Barang', 'Edit Barang');
    PesanBerhasil('NotifikasiEditBarang');
?>
