<?php
    // Tampilkan rincian pembelian yang dipilih beserta isian retur
    $KodeIzin = 'Retur Pembelian';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";
    $DataPembelian = AmbilPembelianWajib($Conn);
    $id_transaksi  = (int)$DataPembelian['id_transaksi'];
    if ($DataPembelian['kategori_transaksi'] !== 'Pembelian') {
        PesanGagal('Transaksi pembelian tidak ditemukan.');
    }
    echo '<input type="hidden" name="versi" value="' . VersiPenjualan($Conn, $id_transaksi) . '">';
    echo '<input type="hidden" name="nilai_tampil" id="NilaiTampilRetur" value="">';
    BarisDetail('Tanggal Pembelian', Esc(UtcKeLokal($DataPembelian['datetime_transaksi'], 'd/m/Y H:i T')));
    BarisDetail('Supplier', NamaSupplier($DataPembelian));
    if ($DataPembelian['selisih'] > 0) {
        BarisDetail('Sisa Utang', TampilJumlahKas($DataPembelian['selisih']) . '<br><small>Nilai retur memotong utang ini lebih dulu</small>');
    }
?>
<b class="d-block mb-2">Pilih Barang</b>
<div class="table-responsive mb-3">
    <table class="table table-sm table-hover align-middle mb-0">
        <thead>
            <tr>
                <td></td>
                <td align="left"><b>Kode</b></td>
                <td align="left"><b>Nama Barang</b></td>
                <td align="right"><b>Harga</b></td>
                <td align="right"><b>QTY</b></td>
                <td align="right"><b>Diskon</b></td>
                <td align="right"><b>Dapat Diretur</b></td>
            </tr>
        </thead>
        <tbody>
            <?php
                foreach (AmbilRincianPenjualan($Conn, $id_transaksi) as $rincian) {
                    $id   = (int)$rincian['id_transaksi_rincian'];
                    $stok = empty($rincian['id_barang']) ? null : AmbilBaris($Conn, 'barang', 'id_barang', (string)$rincian['id_barang']);
                    $info = $stok === null ? 'Data barang sudah dihapus, sehingga stok tidak berubah.' : 'Stok saat ini ' . FormatAngka($stok['stok_barang']) . ' ' . $stok['satuan_barang'] . '. Barang retur mengurangi stok' . ($rincian['no_batch'] === null ? '' : ' dan batch ' . $rincian['no_batch']) . '.';
                    $sisa = round((float)$rincian['qty'] - SudahDiretur($Conn, $id)['qty'], 2);
            ?>
                <tr>
                    <td align="center"><input type="radio" class="form-check-input" name="id_transaksi_rincian" id="RincianRetur<?php echo $id; ?>" value="<?php echo $id; ?>" data-sisa="<?php echo $sisa; ?>" data-info="<?php echo Esc($info); ?>" required<?php echo $sisa > 0 ? '' : ' disabled'; ?>></td>
                    <td align="left"><?php echo Esc($rincian['kode_barang'] ?? '-'); ?></td>
                    <td align="left">
                        <label for="RincianRetur<?php echo $id; ?>"><?php echo Esc($rincian['nama_barang']); ?></label>
                        <?php echo $rincian['no_batch'] === null ? '' : '<br><small class="text-muted">Batch ' . Esc($rincian['no_batch']) . '</small>'; ?>
                    </td>
                    <td align="right" class="text-nowrap"><?php echo TampilJumlahKas($rincian['harga']); ?></td>
                    <td align="right" class="text-nowrap"><?php echo FormatAngka($rincian['qty']) . ' ' . Esc($rincian['satuan']); ?></td>
                    <td align="right" class="text-nowrap"><?php echo TampilJumlahKas($rincian['diskon_rp']); ?></td>
                    <td align="right" class="text-nowrap"><?php echo $sisa > 0 ? FormatAngka($sisa) . ' ' . Esc($rincian['satuan']) : 'Sudah diretur'; ?></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
<div class="d-none" id="BagianReturPembelian">
    <?php if ($Conn->query("SELECT 1 FROM stok_opename WHERE status = 0 LIMIT 1")->num_rows > 0) { ?>
        <div class="alert alert-warning"><small>Sesi stok opname sedang berjalan. Barang yang keluar dari stok dapat membuat hasil opname tidak sesuai.</small></div>
    <?php } ?>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="QtyRetur">QTY Retur</label>
            <input type="number" class="form-control" name="qty" id="QtyRetur" min="0.01" step="0.01" required>
        </div>
        <div class="col-md-6 mb-3">
            <label for="WaktuRetur">Tanggal dan Jam Retur</label>
            <input type="datetime-local" class="form-control" name="datetime_transaksi" id="WaktuRetur" value="<?php echo WaktuLokal('Y-m-d\TH:i'); ?>" required>
        </div>
    </div>
    <small class="d-block mb-3" id="InfoStokRetur"></small>
    <div class="row mb-2">
        <div class="col-6">Nilai Retur <small class="text-muted" id="InfoPpnRetur"></small></div>
        <div class="col-6 text-end" id="NilaiRetur">Rp 0</div>
    </div>
    <div class="row mb-2" id="BarisPotongRetur">
        <div class="col-6">Potong Utang</div>
        <div class="col-6 text-end" id="PotongRetur">Rp 0</div>
    </div>
    <div class="row mb-3">
        <div class="col-6"><b>Uang yang Diterima</b></div>
        <div class="col-6 text-end"><b class="fs-5" id="KembaliRetur">Rp 0</b></div>
    </div>
    <div class="row d-none" id="BagianUangRetur">
        <div class="col-md-12 mb-2">
            <small class="text-muted">Uang dari supplier harus diterima penuh saat retur disimpan.</small>
        </div>
        <div class="col-md-6 mb-3">
            <label for="MetodeRetur">Metode Pembayaran</label>
            <select class="form-control" name="metode" id="MetodeRetur" required>
                <?php foreach (DaftarMetode($Conn) as $metode) { ?>
                    <option value="<?php echo Esc($metode); ?>"><?php echo Esc($metode); ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="col-md-6 mb-3">
            <label for="KasRetur">Masuk ke Kas</label>
            <select class="form-control" name="id_kas" id="KasRetur" required>
                <?php echo OpsiKas($Conn); ?>
            </select>
        </div>
    </div>
    <div class="mb-3">
        <label for="KeteranganRetur">Keterangan (opsional)</label>
        <textarea class="form-control" name="keterangan" id="KeteranganRetur" rows="2" maxlength="255"></textarea>
    </div>
</div>
