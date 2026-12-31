<?php
    // Validasi izin, token, dan isian sebelum menyimpan transaksi penjualan
    $KodeIzin  = 'Tambah Penjualan';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjang.php";
    $Konteks    = AmbilKonteksPenjualan($Conn);
    $keterangan = is_string($_POST['keterangan'] ?? null) ? trim(str_replace("\r\n", "\n", $_POST['keterangan'])) : '';
    if (mb_strlen($keterangan, 'UTF-8') > 255) {
        PesanGagal('Keterangan maksimal 255 karakter.');
    }
    $keterangan = $keterangan === '' ? null : $keterangan;
    $cash       = trim(is_string($_POST['cash'] ?? null) ? $_POST['cash'] : '') === '' ? 0.0 : BacaRupiah($_POST['cash']);
    if ($cash === null) {
        PesanGagal('Cash harus berupa angka bulat dan maksimal 13 digit.');
    }
    $metode    = in_array($_POST['metode'] ?? '', DaftarMetode($Conn), true) ? $_POST['metode'] : null;
    $id_kas    = is_string($_POST['id_kas'] ?? null) ? (int)$_POST['id_kas'] : 0;
    $namaAkses = AmbilBaris($Conn, 'akses', 'id_akses', (string)$SessionIdAkses)['nama_akses'];

    try {
        $kode = BuatKodeTransaksi($Conn, 'PJ');
        $now  = WaktuUtc();
        $Conn->begin_transaction();

        // Kunci data berurutan: keranjang, kas, member, barang, lalu batch.
        // Keranjang dihapus dalam proses yang sama, sehingga pengiriman ganda hanya menghasilkan satu transaksi.
        $isi = AmbilKeranjang($Conn, $SessionIdAkses, true);
        if (empty($isi)) {
            BatalKeranjang($Conn, 'Belum ada rincian barang. Jika transaksi ini baru saja disimpan, periksa daftar penjualan.');
        }
        $kas         = $cash > 0 ? KunciKas($Conn, [$id_kas]) : [];
        $id_anggota  = $Konteks['anggota'] === null ? null : (int)$Konteks['anggota']['id_anggota'];
        $namaAnggota = $id_anggota === null ? null : AmbilNamaTerkunci($Conn, 'anggota', 'id_anggota', 'nama', $id_anggota, 'Member');
        KunciBarisStok($Conn, 'barang', array_column($isi, 'id_barang'));
        KunciBarisStok($Conn, 'barang_bacth', array_column($isi, 'id_barang_bacth'));

        // Hitung ulang dari data terbaru; total yang berbeda dari layar harus diperiksa kasir lebih dulu
        $keranjang = HitungKeranjang($Conn, $isi, $Konteks);
        if (!empty($keranjang['galat'])) {
            BatalKeranjang($Conn, implode(' ', $keranjang['galat']));
        }
        $jumlah = $keranjang['jumlah'];
        if ($jumlah > BATAS_ANGKA_BARANG) {
            BatalKeranjang($Conn, 'Total tagihan melebihi 13 digit.');
        }
        if ((string)$jumlah !== ($_POST['jumlah_tampil'] ?? null)) {
            BatalKeranjang($Conn, 'Total tagihan berubah menjadi ' . TampilJumlahKas($jumlah) . ' karena harga, diskon, atau rincian baru saja diperbarui. Periksa kembali lalu simpan ulang.');
        }

        // Tentukan pembayaran, kembalian, dan piutang
        $tagihan = HitungPembayaran($jumlah, (int)$cash);
        if ($tagihan['pembayaran'] > 0 && $metode === null) {
            BatalKeranjang($Conn, 'Metode pembayaran belum dipilih.');
        }
        if ($tagihan['pembayaran'] > 0 && !isset($kas[$id_kas])) {
            BatalKeranjang($Conn, 'Kas belum dipilih atau sudah dihapus.');
        }
        $tempo = null;
        if ($tagihan['selisih'] > 0) {
            if ($id_anggota === null) {
                BatalKeranjang($Conn, 'Cash kurang ' . TampilJumlahKas($tagihan['selisih']) . '. Piutang hanya untuk member, sedangkan pembeli umum harus lunas.');
            }
            $tempo = AmbilInputTempo($Konteks['waktu']);
        }
        $gagal = UbahStok($Conn, PerubahanStok($keranjang['baris'], -1));
        if (!empty($gagal)) {
            BatalKeranjang($Conn, implode(' ', $gagal));
        }

        // Simpan transaksi beserta rincian dan salinan data barangnya
        $status = $tagihan['selisih'] > 0 ? 'Piutang' : 'Lunas';
        $uang   = (int)$cash;
        $stmt   = $Conn->prepare("INSERT INTO transaksi (kode_transaksi, kategori_transaksi, datetime_transaksi, id_anggota, nama_anggota, jumlah, pembayaran, selisih, cash, kembalian, status, keterangan, CreateById, CreateByName, CreateAt) VALUES (?, 'Penjualan', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssisiiiiississ", $kode, $Konteks['waktu'], $id_anggota, $namaAnggota, $jumlah, $tagihan['pembayaran'], $tagihan['selisih'], $uang, $tagihan['kembalian'], $status, $keterangan, $SessionIdAkses, $namaAkses, $now);
        $stmt->execute();
        $id_transaksi = $Conn->insert_id;
        $stmt->close();
        SimpanRincianPenjualan($Conn, $id_transaksi, $keranjang['baris']);
        SimpanPpn($Conn, $id_transaksi, $Konteks['ppn'], $keranjang['ppn_rp']);

        // Uang yang masuk ke kas tidak termasuk kembalian
        if ($tagihan['pembayaran'] > 0) {
            CatatPembayaranOperasional($Conn, $id_transaksi, ['waktu' => $Konteks['waktu'], 'metode' => $metode, 'nominal' => $tagihan['pembayaran'], 'id_kas' => $id_kas, 'keterangan' => $keterangan, 'arah' => 'Masuk'], $SessionIdAkses, $namaAkses);
        }
        if ($tempo !== null) {
            SimpanTempoOperasional($Conn, $id_transaksi, $tempo);
        }
        KosongkanKeranjang($Conn, $SessionIdAkses);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Tambah penjualan', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Penjualan', 'Input Penjualan');

    // Hasil dibaca Penjualan.js untuk membuka detail transaksi dan menampilkan kembalian
    PesanBerhasil('NotifikasiTambahPenjualan', json_encode(['id' => $id_transaksi, 'kode' => $kode, 'kembalian' => $tagihan['kembalian']]));
?>
