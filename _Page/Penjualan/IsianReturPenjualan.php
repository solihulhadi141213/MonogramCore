<?php
    // Tampilkan rincian penjualan yang dipilih beserta isian retur
    $KodeIzin = 'Retur Penjualan';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    $DataPenjualan = AmbilPenjualanWajib($Conn);
    $id_transaksi  = (int)$DataPenjualan['id_transaksi'];
    if ($DataPenjualan['kategori_transaksi'] !== 'Penjualan') {
        PesanGagal('Transaksi penjualan tidak ditemukan.');
    }
    echo '<input type="hidden" name="versi" value="' . VersiPenjualan($Conn, $id_transaksi) . '">';
    echo '<input type="hidden" name="nilai_tampil" id="NilaiTampilRetur" value="">';
    BarisDetail('Tanggal Penjualan', Esc(UtcKeLokal($DataPenjualan['datetime_transaksi'], 'd/m/Y H:i T')));
    BarisDetail('Member', NamaMember($DataPenjualan));
    if ($DataPenjualan['selisih'] > 0) {
        BarisDetail('Sisa Piutang', TampilJumlahKas($DataPenjualan['selisih']) . '<br><small>Nilai retur memotong piutang ini lebih dulu</small>');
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
                    $sisa = round((float)$rincian['qty'] - SudahDiretur($Conn, $id)['qty'], 2);
            ?>
                <tr>
                    <td align="center"><input type="radio" class="form-check-input" name="id_transaksi_rincian" id="RincianRetur<?php echo $id; ?>" value="<?php echo $id; ?>" data-sisa="<?php echo $sisa; ?>" data-stok="<?php echo empty($rincian['id_barang']) ? 0 : 1; ?>" required<?php echo $sisa > 0 ? '' : ' disabled'; ?>></td>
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
<div class="d-none" id="BagianReturPenjualan">
    <?php if ($Conn->query("SELECT 1 FROM stok_opename WHERE status = 0 LIMIT 1")->num_rows > 0) { ?>
        <div class="alert alert-warning"><small>Sesi stok opname sedang berjalan. Barang yang kembali ke stok dapat membuat hasil opname tidak sesuai.</small></div>
    <?php } ?>
    <div class="row">
        <div class="col-md-4 mb-3">
            <label for="QtyRetur">QTY Retur</label>
            <input type="number" class="form-control" name="qty" id="QtyRetur" min="0.01" step="0.01" required>
        </div>
        <div class="col-md-4 mb-3">
            <label for="KondisiRetur">Kondisi Barang</label>
            <select class="form-control" name="kondisi_barang" id="KondisiRetur" required>
                <option value="">Pilih</option>
                <option value="Layak Jual">Layak Jual</option>
                <option value="Rusak">Rusak</option>
            </select>
        </div>
        <div class="col-md-4 mb-3">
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
        <div class="col-6">Potong Piutang</div>
        <div class="col-6 text-end" id="PotongRetur">Rp 0</div>
    </div>
    <div class="row mb-3">
        <div class="col-6"><b>Uang yang Harus Dikembalikan</b></div>
        <div class="col-6 text-end"><b class="fs-5" id="KembaliRetur">Rp 0</b></div>
    </div>
    <div class="row d-none" id="BagianUangRetur">
        <div class="col-md-4 mb-3">
            <label for="UangRetur">Nominal Dikembalikan</label>
            <div class="input-group">
                <span class="input-group-text">Rp</span>
                <input type="text" inputmode="numeric" class="form-control input-rupiah" name="uang" id="UangRetur" maxlength="17" placeholder="0">
            </div>
            <small id="InfoUangRetur"></small>
        </div>
        <div class="col-md-4 mb-3 bagian-kas-retur">
            <label for="MetodeRetur">Metode Pembayaran</label>
            <select class="form-control" name="metode" id="MetodeRetur" required>
                <?php foreach (DaftarMetode($Conn) as $metode) { ?>
                    <option value="<?php echo Esc($metode); ?>"><?php echo Esc($metode); ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="col-md-4 mb-3 bagian-kas-retur">
            <label for="KasRetur">Sumber Kas</label>
            <select class="form-control" name="id_kas" id="KasRetur" required>
                <?php echo OpsiKas($Conn); ?>
            </select>
        </div>
    </div>
    <?php
        // Tanggal tempo hanya diminta jika uang yang dikembalikan masih kurang
        $Prefix      = 'Retur';
        $TempoTampil = false;
        include "../TransaksiOperasional/_FieldTempoOperasional.php";
    ?>
    <div class="mb-3">
        <label for="KeteranganRetur">Keterangan (opsional)</label>
        <textarea class="form-control" name="keterangan" id="KeteranganRetur" rows="2" maxlength="255"></textarea>
    </div>
</div>
