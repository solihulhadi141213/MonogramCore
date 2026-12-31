<?php
    // Validasi izin lalu tampilkan detail transaksi dalam lima segmen
    $KodeIzin = 'Detail Transaksi Operasional';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    $DataTransaksi = AmbilOperasionalWajib($Conn);
    $id_transaksi  = (int)$DataTransaksi['id_transaksi'];
    $waktu         = fn($nilai) => Esc(UtcKeLokal($nilai, 'd/m/Y H:i T'));
    $keterangan    = trim((string)$DataTransaksi['keterangan']);

    // Form ini dikirim oleh tombol Cetak pada bagian bawah modal
    echo '<form action="_Page/TransaksiOperasional/ProsesCetakTransaksiOperasional.php" method="POST" target="_blank" id="CetakTransaksiOperasional">
        <input type="hidden" name="csrf_token" value="' . TokenCsrf() . '">
        <input type="hidden" name="id_transaksi" value="' . $id_transaksi . '">
    </form>';

    // Segmen 1: informasi transaksi
    echo '<h6 class="mb-3"><b>Informasi Transaksi</b></h6>';
    BarisDetail('Kode', Esc($DataTransaksi['kode_transaksi']));
    BarisDetail('Tanggal', $waktu($DataTransaksi['datetime_transaksi']));
    BarisDetail('Biaya Operasional', Esc($DataTransaksi['nama_biaya_operasional']) . (empty($DataTransaksi['id_biaya_operasional']) ? '<br><small>Data biaya operasional sudah dihapus</small>' : ''));
    BarisDetail('Supplier / Vendor', trim((string)$DataTransaksi['nama_supplier']) === '' ? '-' : Esc($DataTransaksi['nama_supplier']));
    BarisDetail('Total Transaksi', TampilJumlahKas($DataTransaksi['jumlah']));
    BarisDetail('Sudah Dibayar', TampilJumlahKas($DataTransaksi['pembayaran']));
    BarisDetail('Sisa Utang', TampilJumlahKas($DataTransaksi['selisih']));
    if ($DataTransaksi['kembalian'] > 0) {
        BarisDetail('Uang Diserahkan', TampilJumlahKas($DataTransaksi['cash']));
        BarisDetail('Kembalian', TampilJumlahKas($DataTransaksi['kembalian']));
    }
    BarisDetail('Status', LabelStatusOperasional($DataTransaksi));
    if ($DataTransaksi['status'] === 'Utang' && !empty($DataTransaksi['tanggal_tempo'])) {
        BarisDetail('Tanggal Tempo', Esc(TampilTanggal($DataTransaksi['tanggal_tempo'])));
        BarisDetail('Tanggal Peringatan', Esc(TampilTanggal($DataTransaksi['tanggal_peringatan'])));
    }
    BarisDetail('Keterangan', $keterangan === '' ? '-' : nl2br(Esc($keterangan)));
?>
<hr>
<h6 class="mb-3"><b>Rincian Transaksi</b></h6>
<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
            <tr>
                <td align="center"><b>No</b></td>
                <td align="left"><b>Rincian</b></td>
                <td align="right"><b>Harga</b></td>
                <td align="right"><b>QTY</b></td>
                <td align="right"><b>Diskon</b></td>
                <td align="right"><b>Total</b></td>
            </tr>
        </thead>
        <tbody>
            <?php foreach (AmbilRincianOperasional($Conn, $id_transaksi) as $i => $rincian) { ?>
                <tr>
                    <td align="center"><?php echo $i + 1; ?></td>
                    <td align="left"><?php echo Esc($rincian['rincian']); ?></td>
                    <td align="right" class="text-nowrap"><?php echo TampilJumlahKas($rincian['harga']); ?></td>
                    <td align="right"><?php echo FormatAngka($rincian['qty']); ?></td>
                    <td align="right" class="text-nowrap"><?php echo TampilJumlahKas($rincian['diskon']); ?></td>
                    <td align="right" class="text-nowrap"><?php echo TampilJumlahKas($rincian['total']); ?></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
<hr>
<h6 class="mb-3"><b>Informasi Pembayaran</b></h6>
<?php
    // Segmen 3: seluruh pembayaran
    $DaftarBayar = AmbilPembayaranOperasional($Conn, $id_transaksi);
    if (empty($DaftarBayar)) {
        echo '<p class="text-muted">Belum ada pembayaran.</p>';
    }
    foreach ($DaftarBayar as $bayar) {
        BarisDetail(UtcKeLokal($bayar['datetime_pembayaran'], 'd/m/Y H:i T'), LabelMetode($bayar['metode']) . ' ' . TampilJumlahKas($bayar['nominal']));
    }

    // Segmen 4: uang keluar dari setiap kas
    echo '<hr><h6 class="mb-3"><b>Informasi Kas</b></h6>';
    if (empty($DaftarBayar)) {
        echo '<p class="text-muted">Belum ada uang keluar dari kas.</p>';
    }
    foreach (array_filter($DaftarBayar, fn($bayar) => $bayar['nama_kas'] !== null) as $bayar) {
        BarisDetail($bayar['nama_kas'], '<span class="badge bg-danger">Keluar</span> ' . TampilJumlahKas($bayar['nominal']));
    }

    // Segmen 5: pencatat dan perubahan terakhir
    echo '<hr><h6 class="mb-3"><b>Metadata</b></h6>';
    BarisDetail('Dibuat Oleh', Esc($DataTransaksi['CreateByName']));
    BarisDetail('Dibuat Pada', $waktu($DataTransaksi['CreateAt']));
    BarisDetail('Diubah Oleh', empty($DataTransaksi['UpdateByName']) ? '-' : Esc($DataTransaksi['UpdateByName']));
    BarisDetail('Diubah Pada', $waktu($DataTransaksi['UpdateAt']));
?>
