<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Tambah Transaksi Operasional';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    $input     = AmbilInputOperasional($Conn);
    $namaAkses = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    // Simpan transaksi, rincian, pembayaran, kas, dan tempo dalam satu proses
    try {
        $kode = BuatKodeTransaksi($Conn, 'OP');
        $now  = WaktuUtc();
        $Conn->begin_transaction();
        if ($input['bayar'] > 0) {
            $kas = KunciKas($Conn, [$input['id_kas']]);
            if (!isset($kas[$input['id_kas']])) {
                $Conn->rollback();
                PesanGagal('Kas yang dipilih tidak ditemukan. Muat ulang form dan coba kembali.');
            }
            PeriksaKasCukup($Conn, $kas[$input['id_kas']]['nama_kas'], JumlahKas($Conn, $input['id_kas']), $input['bayar']);
        }
        $namaBiaya    = AmbilNamaTerkunci($Conn, 'biaya_operasional', 'id_biaya_operasional', 'nama_biaya_operasional', $input['id_biaya'], 'Biaya operasional');
        $id_supplier  = $input['id_supplier'] > 0 ? $input['id_supplier'] : null;
        $namaSupplier = $id_supplier === null ? null : AmbilNamaTerkunci($Conn, 'supplier', 'id_supplier', 'nama_supplier', $id_supplier, 'Supplier');

        $stmt = $Conn->prepare("INSERT INTO transaksi (kode_transaksi, kategori_transaksi, datetime_transaksi, id_supplier, nama_supplier, id_biaya_operasional, nama_biaya_operasional, jumlah, pembayaran, selisih, cash, kembalian, status, keterangan, CreateById, CreateByName, CreateAt) VALUES (?, 'Biaya Operasional', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssisisiiiiississ", $kode, $input['waktu'], $id_supplier, $namaSupplier, $input['id_biaya'], $namaBiaya, $input['total'], $input['bayar'], $input['selisih'], $input['cash'], $input['kembalian'], $input['status'], $input['keterangan'], $SessionIdAkses, $namaAkses, $now);
        $stmt->execute();
        $id_transaksi = $Conn->insert_id;
        $stmt->close();
        SimpanRincianOperasional($Conn, $id_transaksi, $input['rincian']);

        // Pembayaran dicatat sebesar uang yang benar-benar keluar, yaitu setelah dikurangi kembalian
        if ($input['bayar'] > 0) {
            CatatPembayaranOperasional($Conn, $id_transaksi, ['waktu' => $input['waktu'], 'metode' => $input['metode'], 'nominal' => $input['bayar'], 'id_kas' => $input['id_kas'], 'keterangan' => $input['keterangan']], $SessionIdAkses, $namaAkses);
        }
        if ($input['tempo'] !== null) {
            $stmt = $Conn->prepare("INSERT INTO transaksi_tempo (id_transaksi, tanggal_tempo, tanggal_peringatan) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $id_transaksi, $input['tempo']['tempo'], $input['tempo']['peringatan']);
            $stmt->execute();
            $stmt->close();
        }
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Tambah transaksi operasional', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Transaksi Operasional', 'Input Transaksi Operasional');
    PesanBerhasil('NotifikasiTambahTransaksiOperasional');
?>
