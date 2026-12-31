<?php
    // Berkas pendukung: memeriksa kecocokan data penjualan atau pembelian beserta retur, kas, dan stoknya.
    // Hanya membaca dan tidak mengubah data. $KategoriAsal berisi 'Penjualan' atau 'Pembelian' dan ditentukan oleh pemanggil.
    if (!isset($KategoriAsal) || !in_array($KategoriAsal, ['Penjualan', 'Pembelian'], true)) {
        http_response_code(404);
        exit;
    }
    $BATAS    = 100;
    $asal     = strtolower($KategoriAsal);
    $kategori = "('{$KategoriAsal}', 'Retur {$KategoriAsal}')";

    // Penjualan dan retur pembelian menambah kas, sedangkan pembelian dan retur penjualan menguranginya
    $kasMasuk = $KategoriAsal === 'Penjualan' ? 'Penjualan' : 'Retur Pembelian';
    $piutang  = $KategoriAsal === 'Penjualan' ? 'Piutang' : 'Utang';

    // Setiap baris berisi keterangan masalah dan syarat yang menandakan datanya tidak cocok
    $masalah = [
        'Tidak memiliki rincian barang'                         => 'd.jumlah_rincian = 0',
        'Jumlah tidak sama dengan total rincian ditambah PPN'   => 'd.jumlah <> d.total_rincian + d.ppn_rincian',
        'PPN transaksi tidak sama dengan PPN rincian'           => 'd.ppn <> d.ppn_rincian',
        'Subtotal, diskon, dan jumlah pada rincian tidak cocok' => 'd.rincian_salah > 0',
        'Pembayaran tidak sama dengan total riwayat pembayaran' => 'd.pembayaran <> d.total_bayar',
        'Catatan kas tidak sama dengan pembayarannya'           => 'd.kas_salah > 0 OR d.kas_lepas > 0',
        'Sisa piutang atau utang tidak sesuai perhitungan'      => 'd.selisih <> d.jumlah - d.pembayaran - d.potong',
        'Status tidak sesuai dengan sisa tagihan'               => "d.status <> IF(d.selisih = 0, 'Lunas', IF(d.kategori_transaksi = '{$KategoriAsal}', '{$piutang}', 'Utang'))",
        "Retur tidak terhubung dengan {$asal} asalnya"          => "d.kategori_transaksi = 'Retur {$KategoriAsal}' AND d.jumlah_asal = 0",
        "QTY yang diretur melebihi QTY {$asal}"                 => 'd.retur_lebih > 0'
    ];
    $kolom = [];
    foreach (array_values($masalah) as $i => $syarat) {
        $kolom[] = "({$syarat}) AS m{$i}";
    }

    // Seluruh query membaca data pada saat yang sama agar transaksi yang sedang disimpan tidak dianggap salah
    $Conn->begin_transaction(MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT);
    $sumber = "SELECT t.id_transaksi, t.kode_transaksi, t.kategori_transaksi, t.datetime_transaksi, t.status,
            CAST(COALESCE(t.jumlah, 0) AS SIGNED) AS jumlah, CAST(COALESCE(t.pembayaran, 0) AS SIGNED) AS pembayaran, CAST(COALESCE(t.selisih, 0) AS SIGNED) AS selisih,
            COALESCE(r.jumlah_rincian, 0) AS jumlah_rincian, COALESCE(r.total_rincian, 0) AS total_rincian, COALESCE(r.ppn_rincian, 0) AS ppn_rincian,
            COALESCE(r.rincian_salah, 0) AS rincian_salah, COALESCE(r.retur_lebih, 0) AS retur_lebih,
            COALESCE(p.ppn, 0) AS ppn, COALESCE(b.total_bayar, 0) AS total_bayar, COALESCE(b.kas_salah, 0) AS kas_salah, COALESCE(l.kas_lepas, 0) AS kas_lepas,
            CAST(COALESCE(IF(t.kategori_transaksi = '{$KategoriAsal}', a.potong, x.potong), 0) AS SIGNED) AS potong, COALESCE(x.jumlah_asal, 0) AS jumlah_asal
        FROM transaksi t
        LEFT JOIN (
            SELECT i.id_transaksi, COUNT(*) AS jumlah_rincian, SUM(i.total) AS total_rincian, SUM(i.ppn_rp) AS ppn_rincian,
                SUM(i.total <> i.sub_total - i.diskon_rp) AS rincian_salah, SUM(COALESCE(u.qty_retur, 0) > i.qty) AS retur_lebih
            FROM transaksi_rincian i
            LEFT JOIN (
                SELECT tr.id_transaksi_rincian, SUM(ri.qty) AS qty_retur
                FROM transaksi_retur tr JOIN transaksi_rincian ri ON ri.id_transaksi = tr.id_transaksi_retur
                GROUP BY tr.id_transaksi_rincian
            ) u ON u.id_transaksi_rincian = i.id_transaksi_rincian
            GROUP BY i.id_transaksi
        ) r ON r.id_transaksi = t.id_transaksi
        LEFT JOIN (SELECT id_transaksi, SUM(ppn_rp) AS ppn FROM transaksi_ppn GROUP BY id_transaksi) p ON p.id_transaksi = t.id_transaksi
        LEFT JOIN (
            SELECT y.id_transaksi, SUM(y.nominal) AS total_bayar, SUM(COALESCE(k.nominal, 0) <> y.nominal) AS kas_salah
            FROM transaksi_pembayaran y
            JOIN transaksi ty ON ty.id_transaksi = y.id_transaksi
            LEFT JOIN (
                SELECT id_transaksi_pembayaran, id_transaksi, SUM(IF(arah_kas = 'Masuk', nominal, 0)) - SUM(IF(arah_kas = 'Keluar', nominal, 0)) AS masuk,
                    ABS(SUM(IF(arah_kas = 'Masuk', nominal, 0)) - SUM(IF(arah_kas = 'Keluar', nominal, 0))) AS nominal
                FROM transaksi_kas GROUP BY id_transaksi_pembayaran, id_transaksi
            ) k ON k.id_transaksi_pembayaran = y.id_transaksi_pembayaran AND k.id_transaksi = y.id_transaksi AND (k.masuk > 0) = (ty.kategori_transaksi = '{$kasMasuk}')
            GROUP BY y.id_transaksi
        ) b ON b.id_transaksi = t.id_transaksi
        LEFT JOIN (SELECT id_transaksi, COUNT(*) AS kas_lepas FROM transaksi_kas WHERE id_transaksi_pembayaran IS NULL GROUP BY id_transaksi) l ON l.id_transaksi = t.id_transaksi
        LEFT JOIN (SELECT id_transaksi_referensi_retur, SUM(potong_piutang) AS potong FROM transaksi_retur GROUP BY id_transaksi_referensi_retur) a ON a.id_transaksi_referensi_retur = t.id_transaksi
        LEFT JOIN (SELECT id_transaksi_retur, SUM(potong_piutang) AS potong, COUNT(*) AS jumlah_asal FROM transaksi_retur GROUP BY id_transaksi_retur) x ON x.id_transaksi_retur = t.id_transaksi
        WHERE t.kategori_transaksi IN {$kategori}";
    $diperiksa = (int)$Conn->query("SELECT COUNT(*) AS jumlah FROM transaksi WHERE kategori_transaksi IN {$kategori}")->fetch_assoc()['jumlah'];
    $DaftarTransaksi = $Conn->query("SELECT d.id_transaksi, d.kode_transaksi, d.datetime_transaksi, " . implode(', ', $kolom) . " FROM ({$sumber}) d
        WHERE (" . implode(') OR (', $masalah) . ") ORDER BY d.datetime_transaksi DESC, d.id_transaksi DESC LIMIT " . ($BATAS + 1))->fetch_all(MYSQLI_ASSOC);

    // Stok atau batch yang minus, dan batch yang masih terdaftar melebihi stok barangnya
    $DaftarStok = $Conn->query("SELECT b.kode_barang, b.nama_barang, b.satuan_barang, COALESCE(b.stok_barang, 0) AS stok, COALESCE(h.total, 0) AS total_batch, COALESCE(h.minus, 0) AS minus
        FROM barang b
        LEFT JOIN (SELECT id_barang, SUM(IF(status = 'Terdaftar', qty_batch, 0)) AS total, SUM(qty_batch < 0) AS minus FROM barang_bacth GROUP BY id_barang) h ON h.id_barang = b.id_barang
        WHERE COALESCE(b.stok_barang, 0) < 0 OR COALESCE(h.minus, 0) > 0 OR COALESCE(h.total, 0) > GREATEST(COALESCE(b.stok_barang, 0), 0)
        ORDER BY b.nama_barang ASC LIMIT " . ($BATAS + 1))->fetch_all(MYSQLI_ASSOC);
    $Conn->commit();

    // Judul bagian beserta jumlah temuannya; daftar dibatasi agar modal tetap ringan
    $judul = function ($teks, $daftar) use ($BATAS) {
        $jumlah = count($daftar) > $BATAS ? 'lebih dari ' . $BATAS : count($daftar);
        echo '<div class="mb-2"><b>' . $teks . '</b> ' . ($daftar ? '<span class="badge bg-danger">' . $jumlah . ' tidak cocok</span>' : '<span class="badge bg-success">Cocok</span>') . '</div>';
    };
    BarisDetail('Transaksi Diperiksa', number_format($diperiksa, 0, ',', '.') . ' transaksi');
    $judul($KategoriAsal . ' dan Retur', $DaftarTransaksi);
?>
<?php if ($DaftarTransaksi) { ?>
    <div class="table-responsive mb-3" style="max-height: 300px;">
        <table class="table table-hover align-middle">
            <thead><tr><th>Kode</th><th>Tanggal</th><th>Masalah</th></tr></thead>
            <tbody>
                <?php foreach (array_slice($DaftarTransaksi, 0, $BATAS) as $data) { ?>
                    <tr>
                        <td><a href="index.php?Page=<?php echo $KategoriAsal; ?>&amp;detail=<?php echo (int)$data['id_transaksi']; ?>" target="_blank"><?php echo Esc($data['kode_transaksi']); ?></a></td>
                        <td><?php echo Esc(UtcKeLokal($data['datetime_transaksi'], 'd/m/Y H:i T')); ?></td>
                        <td>
                            <?php
                                foreach (array_keys($masalah) as $i => $keterangan) {
                                    echo $data['m' . $i] ? '<div>' . $keterangan . '</div>' : '';
                                }
                            ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
<?php } ?>
<?php $judul('Stok dan Batch', $DaftarStok); ?>
<?php if ($DaftarStok) { ?>
    <div class="table-responsive mb-3" style="max-height: 300px;">
        <table class="table table-hover align-middle">
            <thead><tr><th>Kode Barang</th><th>Nama Barang</th><th class="text-end">Stok</th><th class="text-end">Total Batch</th><th>Masalah</th></tr></thead>
            <tbody>
                <?php foreach (array_slice($DaftarStok, 0, $BATAS) as $data) { ?>
                    <tr>
                        <td><?php echo Esc($data['kode_barang']); ?></td>
                        <td><?php echo Esc($data['nama_barang']); ?></td>
                        <td class="text-end"><?php echo FormatAngka($data['stok']) . ' ' . Esc($data['satuan_barang']); ?></td>
                        <td class="text-end"><?php echo FormatAngka($data['total_batch']); ?></td>
                        <td>
                            <?php
                                echo $data['stok'] < 0 ? '<div>Stok barang minus</div>' : '';
                                echo $data['minus'] > 0 ? '<div>QTY batch minus</div>' : '';
                                echo $data['total_batch'] > max(0, $data['stok']) ? '<div>Total batch melebihi stok barang</div>' : '';
                            ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
<?php } ?>
<div class="alert alert-info mb-0">
    <small>Pemeriksaan ini hanya membaca data dan tidak mengubah apa pun. Riwayat keluar masuk stok belum dicatat, sehingga stok hanya diperiksa dari nilai minus dan perbandingan dengan batch.</small>
</div>
