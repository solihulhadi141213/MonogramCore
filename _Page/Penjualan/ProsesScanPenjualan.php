<?php
    // Validasi izin dan token, lalu tambahkan satu barang dari kode hasil scan
    $KodeIzin  = empty($_POST['id_transaksi']) ? 'Tambah Penjualan' : 'Edit Penjualan';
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
    $isi   = array_values(array_filter(AmbilKeranjang($Conn, $SessionIdAkses, IdDraft($Konteks)), fn($baris) => (int)$baris['id_barang'] === $id));
    $harga = (int)(end($isi)['id_barang_kategori_harga'] ?? 0);

    // Hitung sisa setiap batch setelah dikurangi isi keranjang
    $sisaBatch = [];
    foreach (BatchPenjualan($Conn, $id, $Konteks) as $batch) {
        $sisaBatch[(int)$batch['id_barang_bacth']] = (float)$batch['qty_batch'];
    }
    foreach ($isi as $baris) {
        if (isset($sisaBatch[(int)$baris['id_barang_bacth']])) {
            $sisaBatch[(int)$baris['id_barang_bacth']] -= (float)$baris['qty'] * (float)$baris['konversi'];
        }
    }
    $cukup = fn($id_batch) => round($sisaBatch[$id_batch] ?? 0, 2) >= 1;

    // Pada mode edit, QTY rincian lama dalam satuan utama ditambah dengan harga saat transaksi selama batchnya masih cukup
    $lama = null;
    foreach ($isi as $baris) {
        if ($baris['satuan'] === $DataBarang['satuan_barang'] && RincianAsal($baris, $Konteks) !== null && (empty($baris['id_barang_bacth']) || $cukup((int)$baris['id_barang_bacth']))) {
            $lama = $baris;
            break;
        }
    }
    if ($harga === 0 && $lama === null) {
        $tersedia = array_filter(HargaPerKategori($Conn, $id), fn($baris) => $baris['harga'] !== null);
        if (empty($tersedia)) {
            PesanGagal('Harga jual ' . $DataBarang['nama_barang'] . ' belum diisi. Lengkapi dulu melalui Master Barang.');
        }
        $harga = (int)reset($tersedia)['id_barang_kategori_harga'];
    }

    // Pilih batch paling dekat kedaluwarsa yang sisanya masih cukup
    $id_batch = (int)(current(array_filter(array_keys($sisaBatch), $cukup)) ?: 0);
    if ($lama !== null) {
        $harga    = 0;
        $id_batch = (int)$lama['id_barang_bacth'];
    }
    try {
        UlangiSaatDeadlock($Conn, fn() => SimpanBarisKeranjang($Conn, $SessionIdAkses, $DataBarang, ['id_barang_kategori_harga' => $harga, 'satuan' => $DataBarang['satuan_barang'], 'id_barang_bacth' => $id_batch, 'qty' => 1.0], $Konteks));
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Scan penjualan', $e);
    }
    PesanBerhasil('NotifikasiScanPenjualan');
?>
