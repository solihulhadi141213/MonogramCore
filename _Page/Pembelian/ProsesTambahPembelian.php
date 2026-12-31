<?php
    // Validasi izin, token, dan isian sebelum menyimpan transaksi pembelian
    $KodeIzin  = 'Tambah Pembelian';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjangPembelian.php";
    unset($_POST['id_transaksi']);
    $Konteks   = AmbilKonteksPembelian($Conn);
    $input     = AmbilInputBayar($Conn);
    $namaAkses = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];
    if ($Konteks['supplier'] === null) {
        PesanGagal('Supplier belum dipilih.');
    }

    try {
        $kode = BuatKodeTransaksi($Conn, 'PB');
        $now  = WaktuUtc();
        $Conn->begin_transaction();

        // Kunci data berurutan: keranjang, kas, supplier, barang, lalu batch.
        // Keranjang dihapus dalam proses yang sama, sehingga pengiriman ganda hanya menghasilkan satu transaksi.
        $isi = AmbilKeranjang($Conn, $SessionIdAkses, null, true, 'Pembelian');
        if (empty($isi)) {
            BatalKeranjang($Conn, 'Belum ada rincian barang. Jika transaksi ini baru saja disimpan, periksa daftar pembelian.');
        }
        $kas          = $input['cash'] > 0 ? KunciKas($Conn, [$input['id_kas']]) : [];
        $id_supplier  = (int)$Konteks['supplier']['id_supplier'];
        $namaSupplier = AmbilNamaTerkunci($Conn, 'supplier', 'id_supplier', 'nama_supplier', $id_supplier, 'Supplier');
        KunciBarisStok($Conn, 'barang', array_column($isi, 'id_barang'));
        KunciBarisStok($Conn, 'barang_bacth', array_column($isi, 'id_barang_bacth'));

        // Hitung ulang dari data terbaru, buat batch baru, lalu perbarui harga pokok sebelum stok bertambah
        $keranjang = PeriksaKeranjangBeli($Conn, $isi, $Konteks);
        $jumlah    = $keranjang['jumlah'];
        $tagihan   = SusunTagihanPembelian($Conn, $jumlah, $input, $Konteks, $kas);
        $rincian   = BuatBatchPembelian($Conn, $keranjang['baris']);
        UbahHargaPokok($Conn, [], $rincian);
        $gagal = UbahStok($Conn, PerubahanStok($rincian, 1));
        if (!empty($gagal)) {
            BatalKeranjang($Conn, implode(' ', $gagal));
        }

        // Simpan transaksi beserta rincian dan salinan data barangnya
        $stmt = $Conn->prepare("INSERT INTO transaksi (kode_transaksi, kategori_transaksi, datetime_transaksi, id_supplier, nama_supplier, nomor_faktur, jumlah, pembayaran, selisih, cash, kembalian, status, keterangan, CreateById, CreateByName, CreateAt) VALUES (?, 'Pembelian', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssissiiiiississ", $kode, $Konteks['waktu'], $id_supplier, $namaSupplier, $Konteks['nomor_faktur'], $jumlah, $tagihan['pembayaran'], $tagihan['selisih'], $input['cash'], $tagihan['kembalian'], $tagihan['status'], $input['keterangan'], $SessionIdAkses, $namaAkses, $now);
        $stmt->execute();
        $id_transaksi = $Conn->insert_id;
        $stmt->close();
        SimpanRincianPenjualan($Conn, $id_transaksi, $rincian);
        SimpanPpn($Conn, $id_transaksi, $Konteks['ppn'], $keranjang['ppn_rp']);

        // Uang yang keluar dari kas tidak termasuk kembalian
        if ($tagihan['pembayaran'] > 0) {
            CatatPembayaranOperasional($Conn, $id_transaksi, ['waktu' => $Konteks['waktu'], 'metode' => $input['metode'], 'nominal' => $tagihan['pembayaran'], 'id_kas' => $input['id_kas'], 'keterangan' => $input['keterangan'], 'arah' => 'Keluar'], $SessionIdAkses, $namaAkses);
        }
        if ($tagihan['tempo'] !== null) {
            SimpanTempoOperasional($Conn, $id_transaksi, $tagihan['tempo']);
        }
        KosongkanKeranjang($Conn, $SessionIdAkses, null, 'Pembelian');
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Tambah pembelian', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Pembelian', 'Input Pembelian');

    // Hasil dibaca Pembelian.js untuk membuka detail transaksi
    PesanBerhasil('NotifikasiTambahPembelian', json_encode(['id' => $id_transaksi, 'kode' => $kode, 'kembalian' => $tagihan['kembalian']]));
?>
