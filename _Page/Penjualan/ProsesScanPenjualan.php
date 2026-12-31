<?php
    // Validasi izin dan token, lalu tambahkan satu barang dari kode hasil scan
    $KodeIzin  = 'Tambah Penjualan';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjang.php";
    $kode = is_string($_POST['kode_barang'] ?? null) ? trim($_POST['kode_barang']) : '';
    if ($kode === '') {
        PesanGagal('Kode barang tidak boleh kosong.');
    }
    $DataBarang = AmbilBaris($Conn, 'barang', 'kode_barang', $kode);
    if (empty($DataBarang)) {
        PesanGagal('Barang dengan kode ' . mb_substr($kode, 0, 50) . ' tidak ditemukan.');
    }
    $Konteks = AmbilKonteksPenjualan($Conn);
    $id      = (int)$DataBarang['id_barang'];

    // Scan berikutnya mengikuti harga yang sudah dipilih; barang baru memakai kategori harga pertama yang terisi
    $isi   = array_values(array_filter(AmbilKeranjang($Conn, $SessionIdAkses), fn($baris) => (int)$baris['id_barang'] === $id));
    $harga = (int)(end($isi)['id_barang_kategori_harga'] ?? 0);
    if ($harga === 0) {
        $tersedia = array_filter(HargaPerKategori($Conn, $id), fn($baris) => $baris['harga'] !== null);
        if (empty($tersedia)) {
            PesanGagal('Harga jual ' . $DataBarang['nama_barang'] . ' belum diisi. Lengkapi dulu melalui Master Barang.');
        }
        $harga = (int)reset($tersedia)['id_barang_kategori_harga'];
    }

    // Pilih batch paling dekat kedaluwarsa yang sisanya masih cukup setelah dikurangi isi keranjang
    $id_batch = 0;
    foreach (BatchDapatDijual($Conn, $id, $Konteks['tanggal']) as $batch) {
        $terpakai = 0;
        foreach ($isi as $baris) {
            $terpakai += (int)$baris['id_barang_bacth'] === (int)$batch['id_barang_bacth'] ? (float)$baris['qty'] * (float)$baris['konversi'] : 0;
        }
        if (round((float)$batch['qty_batch'] - $terpakai, 2) >= 1) {
            $id_batch = (int)$batch['id_barang_bacth'];
            break;
        }
    }
    try {
        SimpanBarisKeranjang($Conn, $SessionIdAkses, $DataBarang, ['id_barang_kategori_harga' => $harga, 'satuan' => $DataBarang['satuan_barang'], 'id_barang_bacth' => $id_batch, 'qty' => 1.0], $Konteks);
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Scan penjualan', $e);
    }
    PesanBerhasil('NotifikasiScanPenjualan');
?>
