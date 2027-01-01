<?php
    // Berkas pendukung: perhitungan khusus Pembelian dan Retur Pembelian.
    // Dimuat setelah ../Akses/_ValidasiRequest.php karena memakai Esc() dan PesanGagal().
    // PPN, retur, tagihan, pembayaran, dan penguncian memakai fungsi yang sama dengan Penjualan.
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include_once __DIR__ . "/../Penjualan/_FungsiPenjualan.php";

    // Satu baris per transaksi pembelian atau retur pembelian beserta tanggal temponya
    const SUMBER_PEMBELIAN = "(SELECT tr.*, tp.tanggal_tempo, tp.tanggal_peringatan
        FROM transaksi tr
        LEFT JOIN transaksi_tempo tp ON tp.id_transaksi = tr.id_transaksi
        WHERE tr.kategori_transaksi IN ('Pembelian', 'Retur Pembelian'))";

    // Kolom yang dicari, kolom tambahan untuk mengurutkan, dan pilihan kategori pada filter
    const CARI_PEMBELIAN     = ['kode_transaksi', 'nama_supplier', 'nomor_faktur'];
    const URUTAN_PEMBELIAN   = ['datetime_transaksi', 'jumlah', 'pembayaran', 'selisih', 'tanggal_tempo'];
    const KATEGORI_PEMBELIAN = ['Pembelian', 'Retur Pembelian'];

    // Menyusun lanjutan query export sesuai filter tabel pembelian
    function QueryExportPembelian($Conn, $gabung = '') {
        return QueryExportPenjualan($Conn, $gabung, [SUMBER_PEMBELIAN, CARI_PEMBELIAN, URUTAN_PEMBELIAN, KATEGORI_PEMBELIAN]);
    }

    // Mengambil satu transaksi pembelian atau retur; null jika tidak ditemukan
    function AmbilPembelian($Conn, $id) {
        $stmt = $Conn->prepare("SELECT t.* FROM " . SUMBER_PEMBELIAN . " t WHERE t.id_transaksi = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $data;
    }

    // Mengambil transaksi dari ID yang dikirim, proses berhenti jika tidak ditemukan
    function AmbilPembelianWajib($Conn) {
        $data = AmbilPembelian($Conn, is_string($_POST['id_transaksi'] ?? null) ? (int)$_POST['id_transaksi'] : 0);
        if (empty($data)) {
            PesanGagal('Transaksi pembelian tidak ditemukan.');
        }
        return $data;
    }

    // Menghentikan proses jika transaksi bukan pembelian atau sudah memiliki retur
    function PeriksaUbahPembelian($Conn, $transaksi, $tindakan) {
        if ($transaksi['kategori_transaksi'] !== 'Pembelian') {
            PesanGagal('Retur pembelian tidak dapat ' . $tindakan . ' melalui menu ini.');
        }
        if (!empty(AmbilReturTerkait($Conn, $transaksi))) {
            PesanGagal('Pembelian ini sudah memiliki retur sehingga tidak dapat ' . $tindakan . '. Hapus returnya terlebih dahulu.');
        }
    }

    // Mengambil pembelian dari ID yang dikirim untuk dibayar; uang retur dari supplier diatur melalui returnya
    function AmbilPembelianDibayar($Conn) {
        $transaksi = AmbilPembelianWajib($Conn);
        PeriksaPembayaranPembelian($transaksi);
        return $transaksi;
    }

    // Menghentikan proses jika pembayarannya milik retur
    function PeriksaPembayaranPembelian($transaksi) {
        if ($transaksi['kategori_transaksi'] !== 'Pembelian') {
            PesanGagal('Penerimaan uang retur tidak dapat diubah. Hapus returnya lalu buat kembali.');
        }
    }

    // Mengubah stok karena pembelian diedit, dihapus, atau diretur; stok yang sudah dipakai tidak dapat ditarik kembali
    function TarikStokPembelian($Conn, $perubahan) {
        $gagal = UbahStok($Conn, $perubahan);
        if (!empty($gagal)) {
            $Conn->rollback();
            PesanGagal('Barang dari pembelian ini sudah terjual atau dipakai transaksi lain. ' . implode(' ', $gagal));
        }
    }

    // Mengambil retur dari ID yang dikirim beserta penghubung dan pembelian asalnya: [retur, penghubung, pembelian]
    function AmbilReturPembelianWajib($Conn) {
        $transaksi = AmbilPembelianWajib($Conn);
        $retur     = AmbilBaris($Conn, 'transaksi_retur', 'id_transaksi_retur', (string)$transaksi['id_transaksi']);
        if ($transaksi['kategori_transaksi'] !== 'Retur Pembelian' || empty($retur)) {
            PesanGagal('Retur pembelian tidak ditemukan.');
        }
        return [$transaksi, $retur, AmbilPembelian($Conn, (int)$retur['id_transaksi_referensi_retur'])];
    }

    // Menampilkan kategori transaksi sebagai badge
    function LabelKategoriPembelian($kategori) {
        return $kategori === 'Pembelian' ? '<span class="badge bg-primary">Pembelian</span>' : '<span class="badge bg-warning text-dark">Retur Pembelian</span>';
    }

    // Menampilkan nama supplier beserta keterangan jika datanya sudah dihapus
    function NamaSupplier($data) {
        $nama = trim((string)$data['nama_supplier']);
        return ($nama === '' ? '-' : Esc($nama)) . (empty($data['id_supplier']) ? '<br><small class="text-muted">Data supplier sudah dihapus</small>' : '');
    }

    // Menghitung satu rincian pembelian dalam rupiah utuh. Diskon diisi dalam persen atau rupiah; keduanya tidak dijumlahkan.
    // Mengembalikan null jika diskon rupiah melebihi subtotal.
    function HitungRincianBeli($harga, $qty, $diskon_persen, $diskon_rp = 0) {
        if ((int)$diskon_persen > 0) {
            return HitungRincian($harga, $qty, $diskon_persen);
        }
        $sub_total = HitungRincian($harga, $qty, 0)['sub_total'];
        if ($diskon_rp < 0 || $diskon_rp > $sub_total) {
            return null;
        }
        return ['sub_total' => $sub_total, 'diskon_rp' => (int)$diskon_rp, 'total' => $sub_total - (int)$diskon_rp];
    }

    // Menghitung harga beli per satuan utama setelah diskon tanpa PPN, untuk disimpan pada rincian transaksi
    function HargaBeliSatuan($total, $qty, $konversi) {
        $jumlah = round((float)$qty * (float)$konversi, 2);
        return $jumlah > 0 ? number_format((float)$total / $jumlah, 2, '.', '') : null;
    }

    // Membuat batch baru dari rincian yang mengisi nomor batch, lalu mengembalikan rincian dengan ID batchnya.
    // QTY dimulai dari 0 karena ditambahkan oleh UbahStok(). Dijalankan di dalam transaksi setelah barang dikunci.
    function BuatBatchPembelian($Conn, $daftar) {
        $dibuat = [];
        $stmt   = $Conn->prepare("INSERT INTO barang_bacth (id_barang, no_batch, expired_date, qty_batch, reminder_date, status) VALUES (?, ?, ?, 0, ?, 'Terdaftar')");
        foreach ($daftar as $nomor => $baris) {
            $no_batch = trim((string)($baris['no_batch'] ?? ''));
            if (!empty($baris['id_barang_bacth']) || $no_batch === '') {
                continue;
            }

            // Beberapa baris dapat memakai batch baru yang sama selama tanggalnya sama
            $kunci   = $baris['id_barang'] . '|' . mb_strtolower($no_batch, 'UTF-8');
            $tanggal = [$baris['expired_date'], $baris['reminder_date']];
            if (isset($dibuat[$kunci]) && $dibuat[$kunci]['tanggal'] !== $tanggal) {
                $Conn->rollback();
                PesanGagal('Batch ' . $no_batch . ' pada ' . $baris['nama_barang'] . ' diisi dengan tanggal yang berbeda.');
            }
            if (!isset($dibuat[$kunci])) {
                try {
                    $stmt->bind_param("isss", $baris['id_barang'], $no_batch, $baris['expired_date'], $baris['reminder_date']);
                    $stmt->execute();
                } catch (mysqli_sql_exception $e) {
                    // Kode 1062: nomor batch yang sama sudah terdaftar pada barang ini
                    if ($e->getCode() !== 1062) {
                        throw $e;
                    }
                    $Conn->rollback();
                    PesanGagal('Batch ' . $no_batch . ' pada ' . $baris['nama_barang'] . ' sudah terdaftar. Pilih batch tersebut dari daftar.');
                }
                $dibuat[$kunci] = ['id' => $Conn->insert_id, 'tanggal' => $tanggal];
            }
            $daftar[$nomor]['id_barang_bacth'] = $dibuat[$kunci]['id'];
        }
        $stmt->close();
        return $daftar;
    }

    // Menghapus batch yang sisanya 0 dan tidak dipakai transaksi mana pun, setelah pembelian dihapus atau diganti
    function HapusBatchKosong($Conn, $daftarId) {
        $stmt = $Conn->prepare("DELETE FROM barang_bacth WHERE id_barang_bacth = ? AND qty_batch = 0 AND NOT EXISTS (SELECT 1 FROM transaksi_rincian r WHERE r.id_barang_bacth = barang_bacth.id_barang_bacth)");
        foreach (array_unique(array_filter(array_map('intval', $daftarId))) as $id) {
            $stmt->bind_param("i", $id);
            $stmt->execute();
        }
        $stmt->close();
    }
?>
