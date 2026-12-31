<?php
    // Berkas pendukung: perhitungan khusus Pembelian dan Retur Pembelian.
    // Dimuat setelah ../Akses/_ValidasiRequest.php karena memakai Esc() dan PesanGagal().
    // PPN, retur, tagihan, pembayaran, dan penguncian memakai fungsi yang sama dengan Penjualan.
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include_once __DIR__ . "/../Penjualan/_FungsiPenjualan.php";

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
