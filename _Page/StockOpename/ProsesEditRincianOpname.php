<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Edit Stok Opname';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    [$id_stok_opename, $id_barang] = AmbilIdRincian();
    $stok_akhir = BacaDesimal($_POST['stok_akhir'] ?? null);
    if ($stok_akhir === null) {
        PesanGagal('Stock akhir wajib diisi dengan angka 0 atau lebih, maksimal 2 angka di belakang koma.');
    }
    $keterangan = trim(is_string($_POST['keterangan'] ?? null) ? $_POST['keterangan'] : '') === '' ? null : AmbilTeks('keterangan', 'Keterangan', 250);

    // Rincian dan stok barang disimpan dalam satu transaksi
    try {
        $Conn->begin_transaction();
        [$barang, $lama] = KunciRincian($Conn, $id_stok_opename, $id_barang);

        // Stok yang berubah setelah form dibuka (misalnya karena penjualan) perlu diperiksa ulang oleh pengguna
        $stok_sistem = $_POST['stok_sistem'] ?? null;
        if (!HitunganSama($lama, $stok_akhir) && (!is_numeric($stok_sistem) || round((float)$stok_sistem, 2) !== round((float)$barang['stok_barang'], 2))) {
            BatalkanTransaksi($Conn, 'Stok barang berubah sejak form ini dibuka. Tutup lalu buka kembali form, kemudian periksa hitungan anda.');
        }
        $gagal = SimpanHasilHitung($Conn, $id_stok_opename, $id_barang, $barang, $lama, $stok_akhir, $keterangan);
        if ($gagal !== '') {
            BatalkanTransaksi($Conn, $gagal);
        }
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Simpan rincian stok opname', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Stok Opname', empty($lama) ? 'Input Rincian Stok Opname' : 'Edit Rincian Stok Opname');
    PesanBerhasil('NotifikasiEditRincianOpname');
?>
