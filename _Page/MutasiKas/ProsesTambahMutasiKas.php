<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Tambah Mutasi Kas';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiMutasiKas.php";
    $saldoAwal = ($_POST['saldo_awal'] ?? '') === '1';
    if ($saldoAwal && IjinAksesSaya($Conn, $SessionIdAkses, 'Saldo Awal Kas') !== 'Ada') {
        PesanGagal('Maaf, anda tidak memiliki izin mencatat saldo awal kas.');
    }
    $input     = AmbilInputMutasi($Conn, $saldoAwal);
    $kategori  = $saldoAwal ? 'Saldo Awal' : 'Mutasi Kas';
    $namaAkses = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    // Simpan transaksi, catatan kas, dan pembayaran dalam satu proses
    try {
        $kode = BuatKodeTransaksi($Conn, 'MUT');
        $now  = WaktuUtc();
        $Conn->begin_transaction();
        $kas = KunciKas($Conn, array_filter([$input['asal'], $input['tujuan']]));
        if (!isset($kas[$input['tujuan']]) || (!$saldoAwal && !isset($kas[$input['asal']]))) {
            $Conn->rollback();
            PesanGagal('Kas yang dipilih tidak ditemukan. Muat ulang form dan coba kembali.');
        }
        if (!$saldoAwal) {
            PeriksaKasAsal($Conn, $kas[$input['asal']], $input);
        } elseif (JumlahTransaksiKas($Conn, $input['tujuan']) > 0) {
            $Conn->rollback();
            PesanGagal('Saldo awal hanya untuk kas yang belum memiliki catatan transaksi.');
        }

        // Mutasi selalu lunas, sehingga nominal yang dibayar sama dengan jumlah
        $stmt = $Conn->prepare("INSERT INTO transaksi (kode_transaksi, kategori_transaksi, datetime_transaksi, jumlah, pembayaran, selisih, cash, kembalian, status, CreateById, CreateByName, CreateAt) VALUES (?, ?, ?, ?, ?, 0, 0, 0, 'Lunas', ?, ?, ?)");
        $stmt->bind_param("sssiiiss", $kode, $kategori, $input['waktu'], $input['nominal'], $input['nominal'], $SessionIdAkses, $namaAkses, $now);
        $stmt->execute();
        $id_transaksi = $Conn->insert_id;
        $stmt->close();

        // Saldo awal bukan pembayaran, jadi tidak dicatat pada transaksi_pembayaran
        $id_pembayaran = null;
        if (!$saldoAwal) {
            $stmt = $Conn->prepare("INSERT INTO transaksi_pembayaran (id_transaksi, datetime_pembayaran, metode, nominal, CreateAt, CreatById, CreatByName) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issisis", $id_transaksi, $input['waktu'], $input['metode'], $input['nominal'], $now, $SessionIdAkses, $namaAkses);
            $stmt->execute();
            $id_pembayaran = $Conn->insert_id;
            $stmt->close();
        }
        CatatKasMutasi($Conn, $id_transaksi, $input, $id_pembayaran);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Tambah mutasi kas', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Mutasi Kas', $saldoAwal ? 'Input Saldo Awal Kas' : 'Input Mutasi Kas');
    PesanBerhasil('NotifikasiTambahMutasiKas');
?>
