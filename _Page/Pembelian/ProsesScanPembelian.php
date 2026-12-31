<?php
    // Validasi izin dan token, lalu tambahkan satu barang dari kode hasil scan
    $KodeIzin  = empty($_POST['id_transaksi']) ? 'Tambah Pembelian' : 'Edit Pembelian';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjangPembelian.php";
    $kode = is_string($_POST['kode_barang'] ?? null) ? trim($_POST['kode_barang']) : '';
    if ($kode === '') {
        PesanGagal('Kode barang tidak boleh kosong.');
    }
    $DataBarang = AmbilBaris($Conn, 'barang', 'kode_barang', $kode);
    if (empty($DataBarang)) {
        PesanGagal('Barang dengan kode ' . mb_substr($kode, 0, 50) . ' tidak ditemukan. Barang baru dapat ditambahkan melalui Tambah Rincian.');
    }

    // Barang yang belum ada di rincian memakai harga awal; pengguna dapat mengubahnya melalui Edit Rincian
    $Konteks = AmbilKonteksPembelian($Conn);
    $harga   = HargaBeliAwal($DataBarang, HargaBeliTerakhir($Conn, (int)$DataBarang['id_barang'], $Konteks), IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') === 'Ada');
    try {
        UlangiSaatDeadlock($Conn, fn() => SimpanBarisBeli($Conn, $SessionIdAkses, $DataBarang, ['harga' => (int)round((float)$harga), 'qty' => 1.0, 'satuan' => $DataBarang['satuan_barang'], 'diskon_persen' => 0, 'diskon' => 0, 'id_barang_bacth' => null, 'no_batch' => null, 'expired_date' => null, 'reminder_date' => null], $Konteks, 0, true));
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Scan pembelian', $e);
    }
    PesanBerhasil('NotifikasiScanPembelian');
?>
