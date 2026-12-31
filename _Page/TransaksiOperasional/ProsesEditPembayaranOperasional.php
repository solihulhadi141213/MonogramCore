<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Pembayaran Transaksi Operasional';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    [$DataTransaksi, $DataBayar] = AmbilPembayaranWajib($Conn);
    $id_transaksi  = (int)$DataTransaksi['id_transaksi'];
    $id_pembayaran = (int)$DataBayar['id_transaksi_pembayaran'];
    $input         = AmbilInputPembayaran($Conn, $DataTransaksi, (int)$DataTransaksi['selisih'] + (int)$DataBayar['nominal']);
    $namaAkses     = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    // Perbarui pembayaran, catatan kas, dan status transaksi dalam satu proses
    try {
        $now = WaktuUtc();
        $Conn->begin_transaction();
        $kas = KunciOperasional($Conn, $id_transaksi, [$DataBayar['id_kas'], $input['id_kas']]);
        PeriksaKasPembayaran($Conn, $kas, $input['id_kas'], $input['nominal'], (int)$DataBayar['id_kas'] === $input['id_kas'] ? (int)$DataBayar['nominal'] : 0);

        $stmt = $Conn->prepare("UPDATE transaksi_pembayaran SET datetime_pembayaran = ?, metode = ?, nominal = ?, UpdateAt = ?, UpdateById = ?, UpdateByName = ? WHERE id_transaksi_pembayaran = ?");
        $stmt->bind_param("ssisisi", $input['waktu'], $input['metode'], $input['nominal'], $now, $SessionIdAkses, $namaAkses, $id_pembayaran);
        $stmt->execute();
        $stmt->close();

        // Catatan kas disusun ulang karena kasnya dapat berganti
        $stmt = $Conn->prepare("DELETE FROM transaksi_kas WHERE id_transaksi_pembayaran = ?");
        $stmt->bind_param("i", $id_pembayaran);
        $stmt->execute();
        $stmt->close();
        CatatKasOperasional($Conn, $id_transaksi, $id_pembayaran, $input);
        PerbaruiStatusOperasional($Conn, $DataTransaksi, $input['tempo'], $SessionIdAkses, $namaAkses);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Edit pembayaran operasional', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Transaksi Operasional', 'Edit Pembayaran Operasional');
    PesanBerhasil('NotifikasiEditPembayaranOperasional');
?>
