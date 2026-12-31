<?php
    // Validasi izin, token, dan isian barang baru dari form pembelian; aturannya sama dengan menu Barang
    $KodeIzin  = 'Tambah Barang';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";

    // Barang tanpa barcode dibuatkan kode unik dengan pola yang sama seperti tombol Generate pada menu Barang
    if (is_string($_POST['kode_barang'] ?? '') && trim($_POST['kode_barang'] ?? '') === '') {
        $karakter = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
        do {
            $kode = 'BRG-';
            for ($i = 0; $i < 8; $i++) {
                $kode .= $karakter[random_int(0, strlen($karakter) - 1)];
            }
        } while (SudahDipakai($Conn, 'barang', 'kode_barang', $kode, 'id_barang'));
        $_POST['kode_barang'] = $kode;
    }

    // Form minimal hanya menerima kode, nama, kategori, satuan, dan harga jual; stok bertambah saat pembelian disimpan
    $_POST          = array_intersect_key($_POST, array_flip(['kode_barang', 'nama_barang', 'kategori_barang', 'satuan_barang', 'harga'])) + ['stok_barang' => '0', 'stok_minimum' => '0'];
    $_FILES         = [];
    $DataBarang     = null;
    $UbahHargaPokok = false;
    include "../Barang/_InputBarang.php";
    try {
        $Conn->begin_transaction();
        $stmt = $Conn->prepare("INSERT INTO barang (kode_barang, nama_barang, kategori_barang, satuan_barang, stok_barang, stok_minimum) VALUES (?, ?, ?, ?, 0, 0)");
        $stmt->bind_param("ssss", $kode_barang, $nama_barang, $kategori_barang, $satuan_barang);
        $stmt->execute();
        $stmt->close();
        $id_barang = (int)$Conn->insert_id;
        GantiHargaBarang($Conn, $id_barang, $DaftarHarga);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        // Kode 1062: kode barang yang sama baru saja disimpan pengguna lain
        if ($e->getCode() === 1062) {
            PesanGagal('Kode barang tersebut sudah terdaftar.');
        }
        PesanErrorServer('Barang baru dari pembelian', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Barang', 'Input Barang');

    // ID dan nama dikirim agar barang baru langsung terpilih pada rincian
    PesanBerhasil('NotifikasiBarangPembelian', json_encode(['id' => $id_barang, 'text' => $kode_barang . ' - ' . $nama_barang]));
?>
