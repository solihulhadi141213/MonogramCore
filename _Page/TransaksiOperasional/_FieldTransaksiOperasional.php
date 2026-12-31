<?php
    // Berkas pendukung: field form transaksi operasional.
    // Perhitungan total, kembalian, dan tampilan tempo dikerjakan TransaksiOperasional.js, lalu dihitung ulang di server.
    if (!defined('SUMBER_OPERASIONAL')) {
        http_response_code(404);
        exit;
    }
    $Prefix = 'Tambah';

    // Seluruh jenis biaya dikirim sebagai data agar pilihan jenis dapat mengikuti kategorinya
    $DaftarBiaya = $Conn->query("SELECT id_biaya_operasional AS id, nama_biaya_operasional AS nama, kategori_biaya_operasional AS kategori FROM biaya_operasional ORDER BY kategori_biaya_operasional ASC, nama_biaya_operasional ASC")->fetch_all(MYSQLI_ASSOC);
    $Kategori    = array_values(array_unique(array_column($DaftarBiaya, 'kategori')));
?>
<?php if (empty($DaftarBiaya)) { ?>
    <div class="alert alert-warning"><small>Belum ada data biaya operasional. Tambahkan dulu melalui menu Biaya Operasional.</small></div>
<?php } ?>
<div class="row">
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>KategoriBiaya">Kategori Biaya</label>
        <select class="form-control pilih-kategori-biaya" id="<?php echo $Prefix; ?>KategoriBiaya" data-biaya="<?php echo Esc(json_encode($DaftarBiaya, JSON_INVALID_UTF8_SUBSTITUTE)); ?>" required>
            <option value="">Pilih</option>
            <?php foreach ($Kategori as $nama) { ?>
                <option value="<?php echo Esc($nama); ?>"><?php echo Esc($nama); ?></option>
            <?php } ?>
        </select>
    </div>
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>JenisBiaya">Biaya Operasional</label>
        <select class="form-control pilih-jenis-biaya" name="id_biaya_operasional" id="<?php echo $Prefix; ?>JenisBiaya" required>
            <option value="">Pilih kategori terlebih dahulu</option>
        </select>
    </div>
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>WaktuTransaksi">Tanggal dan Jam Transaksi</label>
        <input type="datetime-local" class="form-control" name="datetime_transaksi" id="<?php echo $Prefix; ?>WaktuTransaksi" value="<?php echo WaktuLokal('Y-m-d\TH:i'); ?>" required>
        <small>Mengikuti zona waktu anda (<?php echo Esc(WaktuLokal('T')); ?>)</small>
    </div>
    <div class="col-md-6 mb-3">
        <label for="<?php echo $Prefix; ?>SupplierTransaksi">Supplier/Vendor (opsional)</label>
        <select class="form-control select2-form" name="id_supplier" id="<?php echo $Prefix; ?>SupplierTransaksi" data-url="_Page/TransaksiOperasional/PilihanOperasional.php?jenis=supplier" data-placeholder="Pilih supplier" data-allow-clear="true">
            <option value=""></option>
        </select>
    </div>
</div>
<div class="row mb-2 align-items-center">
    <div class="col-6"><b>Rincian Transaksi</b></div>
    <div class="col-6 text-end">
        <button type="button" class="btn btn-sm btn-primary tombol-tambah-rincian">
            <i class="bi bi-plus"></i> Tambah Rincian
        </button>
    </div>
</div>
<div class="table-responsive mb-3">
    <table class="table table-hover align-middle mb-0">
        <thead>
            <tr>
                <td align="center"><b>No</b></td>
                <td align="left"><b>Rincian</b></td>
                <td align="right"><b>Harga</b></td>
                <td align="right"><b>QTY</b></td>
                <td align="right"><b>Diskon</b></td>
                <td align="right"><b>Total</b></td>
                <td align="center"><b>Opsi</b></td>
            </tr>
        </thead>
        <tbody class="daftar-rincian" data-maksimal="<?php echo MAKSIMAL_RINCIAN; ?>" data-isi="[]">
            <!-- Baris rincian disusun oleh TransaksiOperasional.js -->
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" align="right"><b>Total Transaksi</b></td>
                <td align="right" class="text-nowrap"><b class="total-transaksi">Rp 0</b></td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</div>
<div class="row">
    <div class="col-md-6">
        <div class="mb-3">
            <label for="<?php echo $Prefix; ?>CashTransaksi">Uang Dibayar</label>
            <div class="input-group">
                <span class="input-group-text">Rp</span>
                <input type="text" inputmode="numeric" class="form-control input-rupiah input-cash" name="cash" id="<?php echo $Prefix; ?>CashTransaksi" maxlength="17" placeholder="0">
                <button type="button" class="btn btn-outline-secondary tombol-uang-pas">Uang Pas</button>
            </div>
            <small class="info-bayar">Kosongkan jika belum dibayar</small>
        </div>
        <div class="mb-3 bagian-bayar d-none">
            <label for="<?php echo $Prefix; ?>MetodeTransaksi">Metode Pembayaran</label>
            <select class="form-control" name="metode" id="<?php echo $Prefix; ?>MetodeTransaksi" required disabled>
                <option value="">Pilih</option>
                <?php foreach (DaftarMetode($Conn) as $metode) { ?>
                    <option value="<?php echo Esc($metode); ?>"><?php echo Esc($metode); ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="mb-3 bagian-bayar d-none">
            <label for="<?php echo $Prefix; ?>KasTransaksi">Kas yang Digunakan</label>
            <select class="form-control pilih-kas" name="id_kas" id="<?php echo $Prefix; ?>KasTransaksi" required disabled>
                <?php echo OpsiKas($Conn); ?>
            </select>
            <div class="detail-kas"></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="row bagian-tempo d-none">
            <div class="col-md-6 mb-3">
                <label for="<?php echo $Prefix; ?>TanggalTempo">Tanggal Tempo</label>
                <input type="date" class="form-control tanggal-tempo" name="tanggal_tempo" id="<?php echo $Prefix; ?>TanggalTempo" required disabled>
            </div>
            <div class="col-md-6 mb-3">
                <label for="<?php echo $Prefix; ?>TanggalPeringatan">Tanggal Peringatan</label>
                <input type="date" class="form-control tanggal-peringatan" name="tanggal_peringatan" id="<?php echo $Prefix; ?>TanggalPeringatan" required disabled>
            </div>
        </div>
        <div class="mb-3">
            <label for="<?php echo $Prefix; ?>KeteranganTransaksi">Keterangan (opsional)</label>
            <textarea class="form-control" name="keterangan" id="<?php echo $Prefix; ?>KeteranganTransaksi" rows="4" maxlength="255"></textarea>
        </div>
    </div>
</div>
