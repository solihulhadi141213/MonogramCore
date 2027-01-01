<?php
    // Validasi izin dan token, lalu simpan satu rincian ke transaksi_bulk
    $KodeIzin  = empty($_POST['id_transaksi']) ? 'Tambah Penjualan' : 'Edit Penjualan';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjang.php";
    $DataBarang = AmbilDataWajib($Conn, 'barang', 'id_barang', 'Barang');
    $Konteks    = AmbilKonteksPenjualan($Conn);
    $id         = fn($kunci) => is_string($_POST[$kunci] ?? null) ? (int)$_POST[$kunci] : 0;
    $qty        = BacaDesimal($_POST['qty'] ?? null);
    if ($qty === null || $qty <= 0) {
        PesanGagal('QTY harus lebih dari 0 dengan maksimal 2 angka desimal.');
    }
    // Diskon manual bersifat opsional; batasnya terhadap nilai rincian diperiksa saat baris dihitung
    $teksDiskon = is_string($_POST['diskon_manual'] ?? null) ? trim($_POST['diskon_manual']) : '';
    $diskon     = $teksDiskon === '' ? 0 : BacaRupiah($teksDiskon);
    if ($diskon === null) {
        PesanGagal('Diskon manual harus berupa angka bulat, contoh: 5.000');
    }
    // Harga 0 (harga saat transaksi) diperiksa SimpanBarisKeranjang terhadap rincian lama pada mode edit
    $hargaLama = $Konteks['asal'] !== null && ($_POST['id_barang_kategori_harga'] ?? '') === '0' && $id('id_transaksi_bulk') > 0;
    $satuan    = is_string($_POST['satuan'] ?? null) ? $_POST['satuan'] : '';
    if (!$hargaLama && !isset(SatuanJual($Conn, $DataBarang)[$satuan])) {
        PesanGagal('Satuan belum dipilih atau sudah tidak tersedia.');
    }
    if (!$hargaLama && HargaJual($Conn, (int)$DataBarang['id_barang'], $id('id_barang_kategori_harga')) === null) {
        PesanGagal('Harga belum dipilih atau sudah tidak tersedia.');
    }
    try {
        UlangiSaatDeadlock($Conn, fn() => SimpanBarisKeranjang($Conn, $SessionIdAkses, $DataBarang, [
            'id_barang_kategori_harga' => $id('id_barang_kategori_harga'),
            'satuan'                   => $satuan,
            'id_barang_bacth'          => $id('id_barang_bacth'),
            'qty'                      => $qty,
            'diskon_manual'            => (int)$diskon
        ], $Konteks, max(0, $id('id_transaksi_bulk'))));
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Rincian penjualan', $e);
    }
    PesanBerhasil('NotifikasiRincianPenjualan');
?>
