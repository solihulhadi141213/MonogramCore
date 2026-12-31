<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Edit Transaksi Operasional';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    $DataTransaksi = AmbilOperasionalWajib($Conn);
    $id_transaksi  = (int)$DataTransaksi['id_transaksi'];
    $DaftarBayar   = AmbilPembayaranOperasional($Conn, $id_transaksi);
    $input         = AmbilInputOperasional($Conn, $DataTransaksi, $DaftarBayar);
    $namaAkses     = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];
    $BanyakBayar   = count($DaftarBayar) > 1;

    // Pembayaran yang akan dihapus tidak perlu diperiksa tanggalnya
    $WaktuBayar = [];
    foreach ($input['bayar'] > 0 ? $DaftarBayar : [] as $bayar) {
        $WaktuBayar[$bayar['id_transaksi_pembayaran']] = WaktuBayarBaru($bayar, $DataTransaksi['datetime_transaksi'], $input['waktu']);
    }

    // Perbarui transaksi, rincian, pembayaran, kas, dan tempo dalam satu proses
    try {
        $now = WaktuUtc();
        $Conn->begin_transaction();
        $kas = KunciOperasional($Conn, $id_transaksi, array_merge(array_column($DaftarBayar, 'id_kas'), [$BanyakBayar ? 0 : $input['id_kas']]));
        if (!$BanyakBayar && $input['bayar'] > 0) {
            PeriksaKasPembayaran($Conn, $kas, $input['id_kas'], $input['bayar'], 0, $id_transaksi);
        }
        [$id_biaya, $namaBiaya, $id_supplier, $namaSupplier] = AmbilBiayaSupplier($Conn, $input, $DataTransaksi);

        $stmt = $Conn->prepare("UPDATE transaksi SET datetime_transaksi = ?, id_supplier = ?, nama_supplier = ?, id_biaya_operasional = ?, nama_biaya_operasional = ?, jumlah = ?, pembayaran = ?, selisih = ?, cash = ?, kembalian = ?, status = ?, keterangan = ?, UpdateById = ?, UpdateByName = ?, UpdateAt = ? WHERE id_transaksi = ?");
        $stmt->bind_param("sisisiiiiississi", $input['waktu'], $id_supplier, $namaSupplier, $id_biaya, $namaBiaya, $input['total'], $input['bayar'], $input['selisih'], $input['cash'], $input['kembalian'], $input['status'], $input['keterangan'], $SessionIdAkses, $namaAkses, $now, $id_transaksi);
        $stmt->execute();
        $stmt->close();

        // Rincian disusun ulang karena barisnya dapat ditambah, diubah, atau dihapus
        $stmt = $Conn->prepare("DELETE FROM transaksi_rincian_operasional WHERE id_transaksi = ?");
        $stmt->bind_param("i", $id_transaksi);
        $stmt->execute();
        $stmt->close();
        SimpanRincianOperasional($Conn, $id_transaksi, $input['rincian']);

        if ($BanyakBayar) {
            // Beberapa pembayaran: nominal, metode, dan kas tetap; tanggal serta keterangannya mengikuti transaksi
            foreach ($DaftarBayar as $bayar) {
                $id_pembayaran = (int)$bayar['id_transaksi_pembayaran'];
                $stmt = $Conn->prepare("UPDATE transaksi_pembayaran SET datetime_pembayaran = ? WHERE id_transaksi_pembayaran = ?");
                $stmt->bind_param("si", $WaktuBayar[$id_pembayaran], $id_pembayaran);
                $stmt->execute();
                $stmt->close();
            }
            $stmt = $Conn->prepare("UPDATE transaksi_kas SET keterangan = ? WHERE id_transaksi = ?");
            $stmt->bind_param("si", $input['keterangan'], $id_transaksi);
            $stmt->execute();
            $stmt->close();
        } else {
            // Paling banyak satu pembayaran: diubah, ditambahkan, atau dihapus sesuai uang yang dibayar
            $id_pembayaran = (int)($DaftarBayar[0]['id_transaksi_pembayaran'] ?? 0);
            $bayar         = ['waktu' => $WaktuBayar[$id_pembayaran] ?? $input['waktu'], 'metode' => $input['metode'], 'nominal' => $input['bayar'], 'id_kas' => $input['id_kas'], 'keterangan' => $input['keterangan']];
            if ($input['bayar'] > 0 && $id_pembayaran > 0) {
                UbahPembayaranOperasional($Conn, $id_transaksi, $id_pembayaran, $bayar, $SessionIdAkses, $namaAkses);
            } elseif ($input['bayar'] > 0) {
                CatatPembayaranOperasional($Conn, $id_transaksi, $bayar, $SessionIdAkses, $namaAkses);
            } elseif ($id_pembayaran > 0) {
                HapusPembayaranOperasional($Conn, $id_pembayaran);
            }
        }

        // Tempo yang sudah ada tidak dihapus saat transaksi menjadi lunas
        if ($input['tempo'] !== null) {
            SimpanTempoOperasional($Conn, $id_transaksi, $input['tempo']);
        }
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Edit transaksi operasional', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Transaksi Operasional', 'Edit Transaksi Operasional');
    PesanBerhasil('NotifikasiEditTransaksiOperasional');
?>
