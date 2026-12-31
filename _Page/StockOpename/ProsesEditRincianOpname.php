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

        // Jika hanya keterangan yang diubah, hasil hitung dan stok barang tetap
        $StokTetap = !empty($lama) && round((float)$lama['stok_akhir'], 2) === round($stok_akhir, 2);
        if ($StokTetap) {
            $stok_gap = (float)$lama['stok_gap'];
        } else {
            // Stok yang berubah setelah form dibuka (misalnya karena penjualan) perlu diperiksa ulang oleh pengguna
            $stok_sistem = round((float)$barang['stok_barang'], 2);
            if (!is_numeric($_POST['stok_sistem'] ?? null) || round((float)$_POST['stok_sistem'], 2) !== $stok_sistem) {
                BatalkanTransaksi($Conn, 'Stok barang berubah sejak form ini dibuka. Tutup lalu buka kembali form, kemudian periksa hitungan anda.');
            }

            // Selisih lama dikeluarkan agar perbaikan hitungan tetap dibandingkan dengan stok sebelum opname
            $harga     = (float)$barang['harga_beli'];
            $stok_awal = round($stok_sistem - (float)($lama['stok_gap'] ?? 0), 2);
            $stok_gap  = round($stok_akhir - $stok_awal, 2);
            $jumlah    = round($harga * $stok_gap, 2);
            if (abs($jumlah) > BATAS_ANGKA_BARANG || abs($stok_gap) > BATAS_ANGKA_BARANG) {
                BatalkanTransaksi($Conn, 'Selisih stok terlalu besar. Periksa kembali stock akhir.');
            }
        }
        if ($stok_gap != 0 && $keterangan === null) {
            BatalkanTransaksi($Conn, 'Keterangan wajib diisi karena terdapat selisih stok.');
        }

        // Insert jika barang belum dihitung, update jika sudah
        if ($StokTetap) {
            JalankanQuery($Conn, "UPDATE stok_opename_barang SET keterangan = ? WHERE id_stok_opename_barang = ?", [$keterangan, $lama['id_stok_opename_barang']]);
        } else {
            if (empty($lama)) {
                JalankanQuery(
                    $Conn,
                    "INSERT INTO stok_opename_barang (id_stok_opename, id_barang, stok_awal, stok_akhir, stok_gap, harga_beli, jumlah, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                    [$id_stok_opename, $id_barang, $stok_awal, $stok_akhir, $stok_gap, $harga, $jumlah, $keterangan]
                );
            } else {
                JalankanQuery(
                    $Conn,
                    "UPDATE stok_opename_barang SET stok_awal = ?, stok_akhir = ?, stok_gap = ?, harga_beli = ?, jumlah = ?, keterangan = ? WHERE id_stok_opename_barang = ?",
                    [$stok_awal, $stok_akhir, $stok_gap, $harga, $jumlah, $keterangan, $lama['id_stok_opename_barang']]
                );
            }
            JalankanQuery($Conn, "UPDATE barang SET stok_barang = ? WHERE id_barang = ?", [$stok_akhir, $id_barang]);
        }
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Simpan rincian stok opname', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Stok Opname', empty($lama) ? 'Input Rincian Stok Opname' : 'Edit Rincian Stok Opname');
    PesanBerhasil('NotifikasiEditRincianOpname');
?>
