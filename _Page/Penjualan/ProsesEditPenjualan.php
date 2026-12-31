<?php
    // Validasi izin, token, dan isian sebelum menyimpan perubahan penjualan
    $KodeIzin  = 'Edit Penjualan';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjang.php";
    $Konteks = AmbilKonteksPenjualan($Conn);
    if ($Konteks['asal'] === null) {
        PesanGagal('Transaksi penjualan tidak ditemukan.');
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

        // Kunci data berurutan: keranjang, kas, transaksi, barang, batch, lalu member
        $isi = AmbilKeranjang($Conn, $SessionIdAkses, $id_transaksi, true);
        $kas = KunciPenjualan($Conn, $id_transaksi, array_merge(array_column($DaftarBayar, 'id_kas'), [!$BanyakBayar && $input['cash'] > 0 ? $input['id_kas'] : 0]), array_merge($isi, $Konteks['asal']['rincian']));
        $sebelum     = JumlahSetiapKas($Conn, $kas);
        $id_anggota  = (int)($Konteks['anggota']['id_anggota'] ?? 0) ?: null;
        $namaAnggota = $id_anggota === null ? ($Konteks['anggota']['nama'] ?? null) : AmbilNamaTerkunci($Conn, 'anggota', 'id_anggota', 'nama', $id_anggota, 'Member');

        // Hitung ulang dari data terbaru
        $keranjang = PeriksaKeranjang($Conn, $isi, $Konteks);
        $jumlah    = $keranjang['jumlah'];
        if ($BanyakBayar && $jumlah < $input['cash']) {
            BatalKeranjang($Conn, 'Total tagihan tidak boleh kurang dari jumlah yang sudah dibayar, yaitu ' . TampilJumlahKas($input['cash']) . '. Kurangi pembayarannya terlebih dahulu melalui menu Pembayaran.');
        }
        $tagihan = SusunTagihanPenjualan($Conn, $jumlah, $input, $Konteks, $BanyakBayar ? null : $kas);

        // Stok lama dikembalikan dan stok baru dikurangi sekaligus, sehingga hanya selisihnya yang berubah
        $gagal = UbahStok($Conn, array_merge(PerubahanStok($Konteks['asal']['rincian'], 1), PerubahanStok($keranjang['baris'], -1)));
        if (!empty($gagal)) {
            BatalKeranjang($Conn, implode(' ', $gagal));
        }

        $stmt = $Conn->prepare("UPDATE transaksi SET datetime_transaksi = ?, id_anggota = ?, nama_anggota = ?, jumlah = ?, pembayaran = ?, selisih = ?, cash = ?, kembalian = ?, status = ?, keterangan = ?, UpdateById = ?, UpdateByName = ?, UpdateAt = ? WHERE id_transaksi = ?");
        $stmt->bind_param("sisiiiiississi", $Konteks['waktu'], $id_anggota, $namaAnggota, $jumlah, $tagihan['pembayaran'], $tagihan['selisih'], $input['cash'], $tagihan['kembalian'], $tagihan['status'], $input['keterangan'], $SessionIdAkses, $namaAkses, $now, $id_transaksi);
        $stmt->execute();
        $stmt->close();

        // Rincian dan PPN disusun ulang karena barisnya dapat ditambah, diubah, atau dihapus
        foreach (['transaksi_rincian', 'transaksi_ppn'] as $tabel) {
            $stmt = $Conn->prepare("DELETE FROM `{$tabel}` WHERE id_transaksi = ?");
            $stmt->bind_param("i", $id_transaksi);
            $stmt->execute();
            $stmt->close();
        }
        SimpanRincianPenjualan($Conn, $id_transaksi, $keranjang['baris']);
        SimpanPpn($Conn, $id_transaksi, $Konteks['ppn'], $keranjang['ppn_rp']);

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
                'arah'       => 'Masuk'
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
        KosongkanKeranjang($Conn, $SessionIdAkses, $id_transaksi);
        PeriksaKasBerkurang($Conn, $kas, $sebelum);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Edit penjualan', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Penjualan', 'Edit Penjualan');

    // Hasil dibaca Penjualan.js untuk membuka detail transaksi dan menampilkan kembalian
    PesanBerhasil('NotifikasiTambahPenjualan', json_encode(['id' => $id_transaksi, 'kode' => $lama['kode_transaksi'], 'kembalian' => $tagihan['kembalian']]));
?>
