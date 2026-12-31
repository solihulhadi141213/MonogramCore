<?php
    // Validasi izin, token, dan isian sebelum menyimpan transaksi penjualan
    $KodeIzin  = 'Tambah Penjualan';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjang.php";
    unset($_POST['id_transaksi']);
    $Konteks   = AmbilKonteksPenjualan($Conn);
    $input     = AmbilInputBayar($Conn);
    $namaAkses = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    try {
        $kode = BuatKodeTransaksi($Conn, 'PJ');
        $now  = WaktuUtc();
        $Conn->begin_transaction();

        // Kunci data berurutan: keranjang, kas, member, barang, lalu batch.
        // Keranjang dihapus dalam proses yang sama, sehingga pengiriman ganda hanya menghasilkan satu transaksi.
        $isi = AmbilKeranjang($Conn, $SessionIdAkses, null, true);
        if (empty($isi)) {
            BatalKeranjang($Conn, 'Belum ada rincian barang. Jika transaksi ini baru saja disimpan, periksa daftar penjualan.');
        }
        $kas         = $input['cash'] > 0 ? KunciKas($Conn, [$input['id_kas']]) : [];
        $id_anggota  = $Konteks['anggota'] === null ? null : (int)$Konteks['anggota']['id_anggota'];
        $namaAnggota = $id_anggota === null ? null : AmbilNamaTerkunci($Conn, 'anggota', 'id_anggota', 'nama', $id_anggota, 'Member');
        KunciBarisStok($Conn, 'barang', array_column($isi, 'id_barang'));
        KunciBarisStok($Conn, 'barang_bacth', array_column($isi, 'id_barang_bacth'));

        // Hitung ulang dari data terbaru, lalu kurangi stok
        $keranjang = PeriksaKeranjang($Conn, $isi, $Konteks);
        $jumlah    = $keranjang['jumlah'];
        $tagihan   = SusunTagihanPenjualan($Conn, $jumlah, $input, $Konteks, $kas);
        $gagal     = UbahStok($Conn, PerubahanStok($keranjang['baris'], -1));
        if (!empty($gagal)) {
            BatalKeranjang($Conn, implode(' ', $gagal));
        }

        // Simpan transaksi beserta rincian dan salinan data barangnya
        $stmt = $Conn->prepare("INSERT INTO transaksi (kode_transaksi, kategori_transaksi, datetime_transaksi, id_anggota, nama_anggota, jumlah, pembayaran, selisih, cash, kembalian, status, keterangan, CreateById, CreateByName, CreateAt) VALUES (?, 'Penjualan', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssisiiiiississ", $kode, $Konteks['waktu'], $id_anggota, $namaAnggota, $jumlah, $tagihan['pembayaran'], $tagihan['selisih'], $input['cash'], $tagihan['kembalian'], $tagihan['status'], $input['keterangan'], $SessionIdAkses, $namaAkses, $now);
        $stmt->execute();
        $id_transaksi = $Conn->insert_id;
        $stmt->close();
        SimpanRincianPenjualan($Conn, $id_transaksi, $keranjang['baris']);
        SimpanPpn($Conn, $id_transaksi, $Konteks['ppn'], $keranjang['ppn_rp']);

        // Uang yang masuk ke kas tidak termasuk kembalian
        if ($tagihan['pembayaran'] > 0) {
            CatatPembayaranOperasional($Conn, $id_transaksi, ['waktu' => $Konteks['waktu'], 'metode' => $input['metode'], 'nominal' => $tagihan['pembayaran'], 'id_kas' => $input['id_kas'], 'keterangan' => $input['keterangan'], 'arah' => 'Masuk'], $SessionIdAkses, $namaAkses);
        }
        if ($tagihan['tempo'] !== null) {
            SimpanTempoOperasional($Conn, $id_transaksi, $tagihan['tempo']);
        }
        KosongkanKeranjang($Conn, $SessionIdAkses, null);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Tambah penjualan', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Penjualan', 'Input Penjualan');

    // Hasil dibaca Penjualan.js untuk membuka detail transaksi dan menampilkan kembalian
    PesanBerhasil('NotifikasiTambahPenjualan', json_encode(['id' => $id_transaksi, 'kode' => $kode, 'kembalian' => $tagihan['kembalian']]));
?>
