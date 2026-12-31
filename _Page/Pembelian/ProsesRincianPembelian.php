<?php
    // Validasi izin dan token, lalu simpan satu rincian ke transaksi_bulk
    $KodeIzin  = empty($_POST['id_transaksi']) ? 'Tambah Pembelian' : 'Edit Pembelian';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjangPembelian.php";
    $DataBarang = AmbilDataWajib($Conn, 'barang', 'id_barang', 'Barang');
    $Konteks    = AmbilKonteksPembelian($Conn);
    $input      = AmbilInputRincianBeli($Conn, $DataBarang, $Konteks);
    $id         = is_string($_POST['id_transaksi_bulk'] ?? null) ? max(0, (int)$_POST['id_transaksi_bulk']) : 0;
    try {
        UlangiSaatDeadlock($Conn, fn() => SimpanBarisBeli($Conn, $SessionIdAkses, $DataBarang, $input, $Konteks, $id));
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Rincian pembelian', $e);
    }
    PesanBerhasil('NotifikasiRincianPembelian');
?>
