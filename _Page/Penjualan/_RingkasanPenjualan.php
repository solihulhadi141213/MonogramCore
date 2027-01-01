<?php
    // Berkas pendukung: informasi transaksi dan rincian barang untuk modal serta halaman detail
    if (!isset($DataPenjualan)) {
        http_response_code(404);
        exit;
    }
    $AdalahPenjualan = $DataPenjualan['kategori_transaksi'] === 'Penjualan';
    $DaftarRincian   = AmbilRincianPenjualan($Conn, (int)$DataPenjualan['id_transaksi']);
    $DaftarRetur     = AmbilReturTerkait($Conn, $DataPenjualan);
    $DataPpn         = AmbilPpn($Conn, (int)$DataPenjualan['id_transaksi']);
    $PotongPiutang   = array_sum(array_column($DaftarRetur, 'potong_piutang'));
    $keterangan      = trim((string)$DataPenjualan['keterangan']);

?>
<!-- Informasi dan ringkasan berdampingan; istilah pembayaran menyesuaikan arah uang -->
<div class="row">
    <div class="col-md-6 mb-3">
        <div class="border rounded p-3 h-100">
            <h6 class="mb-3"><b>Informasi Transaksi</b></h6>
            <?php
                BarisDetail('Kode', Esc($DataPenjualan['kode_transaksi']) . ' ' . LabelKategoriPenjualan($DataPenjualan['kategori_transaksi']));
                BarisDetail('Tanggal', Esc(UtcKeLokal($DataPenjualan['datetime_transaksi'], 'd/m/Y H:i T')));
                BarisDetail('Member', NamaMember($DataPenjualan));
                BarisDetail('Status', LabelStatusOperasional($DataPenjualan));
                if ($DataPenjualan['status'] !== 'Lunas' && !empty($DataPenjualan['tanggal_tempo'])) {
                    BarisDetail('Tanggal Tempo', Esc(TampilTanggal($DataPenjualan['tanggal_tempo'])));
                    BarisDetail('Tanggal Peringatan', Esc(TampilTanggal($DataPenjualan['tanggal_peringatan'])));
                }
                BarisDetail('Keterangan', $keterangan === '' ? '-' : nl2br(Esc($keterangan)));
            ?>
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <div class="border rounded p-3 h-100">
            <h6 class="mb-3"><b>Ringkasan Transaksi</b></h6>
            <?php
                BarisDetail($DataPpn['rp'] > 0 ? 'PPN ' . FormatAngka($DataPpn['persen']) . '%' : 'PPN', TampilJumlahKas($DataPpn['rp']));
                BarisDetail($AdalahPenjualan ? 'Total Tagihan' : 'Nilai Retur', '<b>' . TampilJumlahKas($DataPenjualan['jumlah']) . '</b>');
                BarisDetail($AdalahPenjualan ? 'Sudah Dibayar' : 'Uang Dikembalikan', TampilJumlahKas($DataPenjualan['pembayaran']));
                if ($PotongPiutang > 0) {
                    BarisDetail($AdalahPenjualan ? 'Dipotong Retur' : 'Potong Piutang', TampilJumlahKas($PotongPiutang));
                }
                BarisDetail($AdalahPenjualan ? 'Sisa Piutang' : 'Sisa Utang', TampilJumlahKas($DataPenjualan['selisih']));

                // Retur tidak memiliki cash dan kembalian
                if ($AdalahPenjualan) {
                    BarisDetail('Cash', TampilJumlahKas((int)$DataPenjualan['cash']));
                    BarisDetail('Kembalian', TampilJumlahKas((int)$DataPenjualan['kembalian']));
                }
            ?>
        </div>
    </div>
</div>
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
