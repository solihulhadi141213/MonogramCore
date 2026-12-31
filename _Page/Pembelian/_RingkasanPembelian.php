<?php
    // Berkas pendukung: informasi transaksi dan rincian barang untuk modal serta halaman detail
    if (!isset($DataPembelian)) {
        http_response_code(404);
        exit;
    }
    $AdalahPembelian = $DataPembelian['kategori_transaksi'] === 'Pembelian';
    $DaftarRincian   = AmbilRincianPenjualan($Conn, (int)$DataPembelian['id_transaksi']);
    $DaftarRetur     = AmbilReturTerkait($Conn, $DataPembelian);
    $DataPpn         = AmbilPpn($Conn, (int)$DataPembelian['id_transaksi']);
    $PotongUtang   = array_sum(array_column($DaftarRetur, 'potong_piutang'));
    $keterangan      = trim((string)$DataPembelian['keterangan']);

    // Informasi transaksi; istilah pembayaran menyesuaikan arah uang
    echo '<h6 class="mb-3"><b>Informasi Transaksi</b></h6>';
    BarisDetail('Kode', Esc($DataPembelian['kode_transaksi']) . ' ' . LabelKategoriPembelian($DataPembelian['kategori_transaksi']));
    BarisDetail('Tanggal', Esc(UtcKeLokal($DataPembelian['datetime_transaksi'], 'd/m/Y H:i T')));
    BarisDetail('Supplier', NamaSupplier($DataPembelian));
    if ($AdalahPembelian) {
        BarisDetail('Nomor Faktur', trim((string)$DataPembelian['nomor_faktur']) === '' ? '-' : Esc($DataPembelian['nomor_faktur']));
    }
    if ($DataPpn['rp'] > 0) {
        BarisDetail('PPN ' . FormatAngka($DataPpn['persen']) . '%', TampilJumlahKas($DataPpn['rp']));
    }
    BarisDetail($AdalahPembelian ? 'Total Tagihan' : 'Nilai Retur', '<b>' . TampilJumlahKas($DataPembelian['jumlah']) . '</b>');
    BarisDetail($AdalahPembelian ? 'Sudah Dibayar' : 'Uang Diterima', TampilJumlahKas($DataPembelian['pembayaran']));
    if ($PotongUtang > 0) {
        BarisDetail($AdalahPembelian ? 'Dipotong Retur' : 'Potong Utang', TampilJumlahKas($PotongUtang));
    }
    // Uang retur selalu diterima penuh, sehingga sisa hanya ada pada pembelian
    if ($AdalahPembelian) {
        BarisDetail('Sisa Utang', TampilJumlahKas($DataPembelian['selisih']));
    }
    if ($DataPembelian['kembalian'] > 0) {
        BarisDetail('Cash', TampilJumlahKas($DataPembelian['cash']));
        BarisDetail('Kembalian', TampilJumlahKas($DataPembelian['kembalian']));
    }
    BarisDetail('Status', LabelStatusOperasional($DataPembelian));
    if ($DataPembelian['status'] !== 'Lunas' && !empty($DataPembelian['tanggal_tempo'])) {
        BarisDetail('Tanggal Tempo', Esc(TampilTanggal($DataPembelian['tanggal_tempo'])));
        BarisDetail('Tanggal Peringatan', Esc(TampilTanggal($DataPembelian['tanggal_peringatan'])));
    }
    BarisDetail('Keterangan', $keterangan === '' ? '-' : nl2br(Esc($keterangan)));
?>
<hr>
<h6 class="mb-3"><b>Rincian Barang</b></h6>
<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
            <tr>
                <td align="center"><b>No</b></td>
                <td align="left"><b>Kode Barang</b></td>
                <td align="left"><b>Nama Barang</b></td>
                <td align="right"><b>Harga</b></td>
                <td align="right"><b>QTY</b></td>
                <td align="right"><b>Subtotal</b></td>
                <td align="right"><b>Diskon</b></td>
                <td align="right"><b>Jumlah</b></td>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($DaftarRincian as $i => $rincian) { ?>
                <tr>
                    <td align="center"><?php echo $i + 1; ?></td>
                    <td align="left"><?php echo Esc($rincian['kode_barang'] ?? '-'); ?></td>
                    <td align="left">
                        <?php echo Esc($rincian['nama_barang']); ?>
                        <?php echo $rincian['no_batch'] === null ? '' : '<br><small class="text-muted">Batch ' . Esc($rincian['no_batch']) . '</small>'; ?>
                    </td>
                    <td align="right" class="text-nowrap"><?php echo TampilJumlahKas($rincian['harga']); ?></td>
                    <td align="right" class="text-nowrap"><?php echo FormatAngka($rincian['qty']) . ' ' . Esc($rincian['satuan']); ?></td>
                    <td align="right" class="text-nowrap"><?php echo TampilJumlahKas($rincian['sub_total']); ?></td>
                    <td align="right" class="text-nowrap"><?php echo TampilJumlahKas($rincian['diskon_rp']) . ($rincian['diskon_persen'] > 0 ? '<br><small class="text-muted">' . (int)$rincian['diskon_persen'] . '%</small>' : ''); ?></td>
                    <td align="right" class="text-nowrap"><?php echo TampilJumlahKas($rincian['total']); ?></td>
                </tr>
            <?php } ?>
            <?php if (empty($DaftarRincian)) { ?>
                <tr><td colspan="8" class="text-center text-muted">Tidak ada rincian barang</td></tr>
            <?php } ?>
        </tbody>
    </table>
</div>
