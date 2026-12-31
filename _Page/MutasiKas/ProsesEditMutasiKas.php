<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Edit Mutasi Kas';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiMutasiKas.php";
    $DataMutasi = AmbilMutasiWajib($Conn);
    WajibIjinSaldoAwal($Conn, $SessionIdAkses, $DataMutasi);
    $id_transaksi = (int)$DataMutasi['id_transaksi'];
    $saldoAwal    = $DataMutasi['kategori_transaksi'] === 'Saldo Awal';
    $input        = AmbilInputMutasi($Conn, $saldoAwal);
    $namaAkses    = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    // Perbarui transaksi, catatan kas, dan pembayaran dalam satu proses
    try {
        $now = WaktuUtc();
        $Conn->begin_transaction();
        $kas = KunciMutasi($Conn, $DataMutasi, [$input['asal'], $input['tujuan']]);
        if (!isset($kas[$input['tujuan']]) || (!$saldoAwal && !isset($kas[$input['asal']]))) {
            $Conn->rollback();
            PesanGagal('Kas yang dipilih tidak ditemukan. Muat ulang form dan coba kembali.');
        }
        if (!$saldoAwal) {
            PeriksaKasAsal($Conn, $kas[$input['asal']], $input, $id_transaksi);
        } elseif ($input['tujuan'] !== (int)$DataMutasi['id_kas_tujuan'] && JumlahTransaksiKas($Conn, $input['tujuan']) > 0) {
            $Conn->rollback();
            PesanGagal('Saldo awal hanya untuk kas yang belum memiliki catatan transaksi.');
        }
        PeriksaKasMinus($Conn, $kas, $id_transaksi, $input);

        $stmt = $Conn->prepare("UPDATE transaksi SET datetime_transaksi = ?, jumlah = ?, pembayaran = ?, UpdateById = ?, UpdateByName = ?, UpdateAt = ? WHERE id_transaksi = ?");
        $stmt->bind_param("siiissi", $input['waktu'], $input['nominal'], $input['nominal'], $SessionIdAkses, $namaAkses, $now, $id_transaksi);
        $stmt->execute();
        $stmt->close();

        // Catatan kas disusun ulang karena biaya transfer dapat ditambah atau dihilangkan
        $stmt = $Conn->prepare("DELETE FROM transaksi_kas WHERE id_transaksi = ?");
        $stmt->bind_param("i", $id_transaksi);
        $stmt->execute();
        $stmt->close();
        CatatKasMutasi($Conn, $id_transaksi, $input, $DataMutasi['id_transaksi_pembayaran']);

        // Saldo awal tidak memiliki data pembayaran
        if (!$saldoAwal) {
            $stmt = $Conn->prepare("UPDATE transaksi_pembayaran SET datetime_pembayaran = ?, metode = ?, nominal = ?, UpdateAt = ?, UpdateById = ?, UpdateByName = ? WHERE id_transaksi = ?");
            $stmt->bind_param("ssisisi", $input['waktu'], $input['metode'], $input['nominal'], $now, $SessionIdAkses, $namaAkses, $id_transaksi);
            $stmt->execute();
            $stmt->close();
        }
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Edit mutasi kas', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Mutasi Kas', $saldoAwal ? 'Edit Saldo Awal Kas' : 'Edit Mutasi Kas');
    PesanBerhasil('NotifikasiEditMutasiKas');
?>
