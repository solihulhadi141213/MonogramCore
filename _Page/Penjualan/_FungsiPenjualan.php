<?php
    // Berkas pendukung: perhitungan yang dipakai bersama oleh Penjualan dan Retur Penjualan.
    // Dimuat setelah ../Akses/_ValidasiRequest.php karena memakai Esc() dan PesanGagal().
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include_once __DIR__ . "/../Barang/_FungsiStok.php";

    // Menghitung satu rincian dalam rupiah utuh: subtotal, potongan diskon, dan total
    function HitungRincian($harga, $qty, $diskon_persen) {
        $sub_total = (int)round((float)$harga * (float)$qty);
        $diskon_rp = (int)round($sub_total * (float)$diskon_persen / 100);
        return ['sub_total' => $sub_total, 'diskon_rp' => $diskon_rp, 'total' => $sub_total - $diskon_rp];
    }

    // Membagi PPN ke setiap rincian; jumlah semua bagian selalu sama dengan PPN dari total seluruh rincian
    function BagiPpn($daftarTotal, $ppn_persen) {
        $bagian    = [];
        $kumulatif = 0;
        $terbagi   = 0;
        foreach ($daftarTotal as $kunci => $total) {
            $kumulatif     += $total;
            $ppn            = (int)round($kumulatif * (float)$ppn_persen / 100);
            $bagian[$kunci] = $ppn - $terbagi;
            $terbagi        = $ppn;
        }
        return $bagian;
    }

    // Menghitung kembalian dan sisa tagihan; pembayaran yang dicatat tidak termasuk kembalian
    function HitungPembayaran($jumlah, $cash) {
        $pembayaran = min($jumlah, $cash);
        return ['pembayaran' => $pembayaran, 'kembalian' => $cash - $pembayaran, 'selisih' => $jumlah - $pembayaran];
    }

    // Mengambil diskon terbesar yang berlaku pada waktu transaksi (UTC); diskon khusus member hanya untuk member aktif
    function DiskonBerlaku($Conn, $id_barang, $waktu, $memberAktif) {
        $member = $memberAktif ? 1 : 0;
        $stmt   = $Conn->prepare("SELECT COALESCE(MAX(diskon), 0) AS diskon FROM barang_diskon WHERE id_barang = ? AND datetime_start <= ? AND datetime_end > ? AND hanya_untuk_member <= ?");
        $stmt->bind_param("issi", $id_barang, $waktu, $waktu, $member);
        $stmt->execute();
        $diskon = (int)$stmt->get_result()->fetch_assoc()['diskon'];
        $stmt->close();
        return $diskon;
    }

    // Menyusun satuan yang dapat dijual: [nama satuan => konversi]; satuan utama selalu bernilai 1
    function SatuanJual($Conn, $barang) {
        $daftar = [$barang['satuan_barang'] => 1.0];
        foreach (SatuanMultiBarang($Conn, (int)$barang['id_barang']) as $satuan) {
            if ((float)$satuan['konversi_multi'] > 0 && !isset($daftar[$satuan['satuan_multi']])) {
                $daftar[$satuan['satuan_multi']] = (float)$satuan['konversi_multi'];
            }
        }
        return $daftar;
    }

    // Mengambil harga jual satuan utama pada sebuah kategori harga; null jika belum diisi
    function HargaJual($Conn, $id_barang, $id_kategori_harga) {
        $stmt = $Conn->prepare("SELECT harga FROM barang_harga WHERE id_barang = ? AND id_barang_kategori_harga = ?");
        $stmt->bind_param("ii", $id_barang, $id_kategori_harga);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return isset($data['harga']) ? (float)$data['harga'] : null;
    }

    // Mengambil QTY dan nominal yang sudah diretur dari satu rincian penjualan
    function SudahDiretur($Conn, $id_transaksi_rincian) {
        $stmt = $Conn->prepare("SELECT COALESCE(SUM(r.qty), 0) AS qty, COALESCE(SUM(r.total), 0) AS total, COALESCE(SUM(r.ppn_rp), 0) AS ppn_rp
            FROM transaksi_retur tr JOIN transaksi_rincian r ON r.id_transaksi = tr.id_transaksi_retur WHERE tr.id_transaksi_rincian = ?");
        $stmt->bind_param("i", $id_transaksi_rincian);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return ['qty' => (float)$data['qty'], 'total' => (int)$data['total'], 'ppn_rp' => (int)$data['ppn_rp']];
    }

    // Menghitung nominal retur sebanding dengan QTY; retur yang menghabiskan QTY memakai seluruh sisa nominal
    // agar jumlah semua retur sama dengan penjualannya. Mengembalikan null jika QTY melebihi sisa yang dapat diretur.
    function HitungRetur($rincian, $sudah, $qty) {
        $sisa = round((float)$rincian['qty'] - $sudah['qty'], 2);
        $qty  = round((float)$qty, 2);
        if ($qty <= 0 || $qty > $sisa) {
            return null;
        }
        $hasil = [];
        foreach (['total', 'ppn_rp'] as $kolom) {
            $sisaNominal   = (int)$rincian[$kolom] - $sudah[$kolom];
            $hasil[$kolom] = $qty === $sisa ? $sisaNominal : min($sisaNominal, (int)round((int)$rincian[$kolom] * $qty / (float)$rincian['qty']));
        }
        $hasil['sub_total'] = max($hasil['total'], (int)round((float)$rincian['harga'] * $qty));
        $hasil['diskon_rp'] = $hasil['sub_total'] - $hasil['total'];
        $hasil['jumlah']    = $hasil['total'] + $hasil['ppn_rp'];
        return $hasil;
    }

    // Menghitung sisa piutang penjualan setelah pembayaran dan pemotongan oleh retur
    function SisaPiutang($Conn, $id_transaksi) {
        $stmt = $Conn->prepare("SELECT CAST(t.jumlah AS SIGNED) - CAST(t.pembayaran AS SIGNED) - COALESCE((SELECT SUM(tr.potong_piutang) FROM transaksi_retur tr WHERE tr.id_transaksi_referensi_retur = t.id_transaksi), 0) AS sisa
            FROM transaksi t WHERE t.id_transaksi = ?");
        $stmt->bind_param("i", $id_transaksi);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (int)($data['sisa'] ?? 0);
    }
?>
