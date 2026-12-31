<?php
    // Validasi izin, token, dan isian sebelum menyimpan perubahan pembelian
    $KodeIzin  = 'Edit Pembelian';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjangPembelian.php";
    $Konteks = AmbilKonteksPembelian($Conn);
    if ($Konteks['asal'] === null) {
        PesanGagal('Transaksi pembelian tidak ditemukan.');
    }
    if ($Konteks['supplier'] === null) {
        PesanGagal('Supplier belum dipilih.');
    }
    $lama         = $Konteks['asal']['transaksi'];
    $id_transaksi = (int)$lama['id_transaksi'];
    $input        = AmbilInputBayar($Conn);
    $DaftarBayar  = AmbilPembayaranOperasional($Conn, $id_transaksi);
    $BanyakBayar  = count($DaftarBayar) > 1;
    $namaAkses    = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    // Beberapa pembayaran hanya diubah melalui modal Pembayaran, sehingga jumlah terbayarnya tetap
    if ($BanyakBayar) {
        $input['cash'] = (int)array_sum(array_column($DaftarBayar, 'nominal'));
    }

    try {
        $now = WaktuUtc();
        $Conn->begin_transaction();

        // Kunci data berurutan: keranjang, kas, transaksi, barang, batch, lalu supplier
        $isi = AmbilKeranjang($Conn, $SessionIdAkses, $id_transaksi, true, 'Pembelian');
        $kas = KunciPenjualan($Conn, $id_transaksi, array_merge(array_column($DaftarBayar, 'id_kas'), [!$BanyakBayar && $input['cash'] > 0 ? $input['id_kas'] : 0]), array_merge($isi, $Konteks['asal']['rincian']));
        $id_supplier  = (int)$Konteks['supplier']['id_supplier'] ?: null;
        $namaSupplier = $id_supplier === null ? $Konteks['supplier']['nama_supplier'] : AmbilNamaTerkunci($Conn, 'supplier', 'id_supplier', 'nama_supplier', $id_supplier, 'Supplier');

        // Hitung ulang dari data terbaru
        $keranjang = PeriksaKeranjangBeli($Conn, $isi, $Konteks);
        $jumlah    = $keranjang['jumlah'];
        if ($BanyakBayar && $jumlah < $input['cash']) {
            BatalKeranjang($Conn, 'Total tagihan tidak boleh kurang dari jumlah yang sudah dibayar, yaitu ' . TampilJumlahKas($input['cash']) . '. Kurangi pembayarannya terlebih dahulu melalui menu Pembayaran.');
        }
        $tagihan = SusunTagihanPembelian($Conn, $jumlah, $input, $Konteks, $BanyakBayar ? null : $kas, $DaftarBayar[0] ?? null);

        // Rincian lama ditarik dan rincian baru dimasukkan sekaligus, sehingga hanya selisih stoknya yang berubah
        $lamaRincian = $Konteks['asal']['rincian'];
        $rincian     = BuatBatchPembelian($Conn, $keranjang['baris']);
        UbahHargaPokok($Conn, $lamaRincian, $rincian);
        TarikStokPembelian($Conn, array_merge(PerubahanStok($lamaRincian, -1), PerubahanStok($rincian, 1)));

        $stmt = $Conn->prepare("UPDATE transaksi SET datetime_transaksi = ?, id_supplier = ?, nama_supplier = ?, nomor_faktur = ?, jumlah = ?, pembayaran = ?, selisih = ?, cash = ?, kembalian = ?, status = ?, keterangan = ?, UpdateById = ?, UpdateByName = ?, UpdateAt = ? WHERE id_transaksi = ?");
        $stmt->bind_param("sissiiiiississi", $Konteks['waktu'], $id_supplier, $namaSupplier, $Konteks['nomor_faktur'], $jumlah, $tagihan['pembayaran'], $tagihan['selisih'], $input['cash'], $tagihan['kembalian'], $tagihan['status'], $input['keterangan'], $SessionIdAkses, $namaAkses, $now, $id_transaksi);
        $stmt->execute();
        $stmt->close();

        // Rincian dan PPN disusun ulang karena barisnya dapat ditambah, diubah, atau dihapus
        foreach (['transaksi_rincian', 'transaksi_ppn'] as $tabel) {
            $stmt = $Conn->prepare("DELETE FROM `{$tabel}` WHERE id_transaksi = ?");
            $stmt->bind_param("i", $id_transaksi);
            $stmt->execute();
            $stmt->close();
        }
        SimpanRincianPenjualan($Conn, $id_transaksi, $rincian);
        SimpanPpn($Conn, $id_transaksi, $Konteks['ppn'], $keranjang['ppn_rp']);
        HapusBatchKosong($Conn, array_column($lamaRincian, 'id_barang_bacth'));

        // Pembayaran yang dicatat bersamaan dengan transaksi mengikuti tanggal barunya
        if ($BanyakBayar) {
            foreach ($DaftarBayar as $bayar) {
                $waktuBayar = WaktuBayarBaru($bayar, $lama['datetime_transaksi'], $Konteks['waktu']);
                $stmt       = $Conn->prepare("UPDATE transaksi_pembayaran SET datetime_pembayaran = ? WHERE id_transaksi_pembayaran = ?");
                $stmt->bind_param("si", $waktuBayar, $bayar['id_transaksi_pembayaran']);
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
            $ada           = $tagihan['pembayaran'] > 0;
            $bayar         = [
                'waktu'      => $ada && $id_pembayaran > 0 ? WaktuBayarBaru($DaftarBayar[0], $lama['datetime_transaksi'], $Konteks['waktu']) : $Konteks['waktu'],
                'metode'     => $input['metode'],
                'nominal'    => $tagihan['pembayaran'],
                'id_kas'     => $input['id_kas'],
                'keterangan' => $input['keterangan'],
                'arah'       => 'Keluar'
            ];
            if ($ada && $id_pembayaran > 0) {
                UbahPembayaranOperasional($Conn, $id_transaksi, $id_pembayaran, $bayar, $SessionIdAkses, $namaAkses);
            } elseif ($ada) {
                CatatPembayaranOperasional($Conn, $id_transaksi, $bayar, $SessionIdAkses, $namaAkses);
            } elseif ($id_pembayaran > 0) {
                HapusPembayaranOperasional($Conn, $id_pembayaran);
            }
        }
        if ($tagihan['tempo'] !== null) {
            SimpanTempoOperasional($Conn, $id_transaksi, $tagihan['tempo']);
        }
        KosongkanKeranjang($Conn, $SessionIdAkses, $id_transaksi, 'Pembelian');
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Edit pembelian', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Pembelian', 'Edit Pembelian');

    // Hasil dibaca Pembelian.js untuk membuka detail transaksi dan menampilkan kembalian
    PesanBerhasil('NotifikasiTambahPembelian', json_encode(['id' => $id_transaksi, 'kode' => $lama['kode_transaksi'], 'kembalian' => $tagihan['kembalian']]));
?>
