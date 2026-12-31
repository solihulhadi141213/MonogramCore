<?php
    // Validasi izin lalu tampilkan ringkasan tagihan dan seluruh pembayaran
    $KodeIzin = 'Pembayaran Transaksi Operasional';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    $DataTransaksi = AmbilOperasionalWajib($Conn);
    $id_transaksi  = (int)$DataTransaksi['id_transaksi'];
    $DaftarBayar   = AmbilPembayaranOperasional($Conn, $id_transaksi);
    BarisDetail('Kode', Esc($DataTransaksi['kode_transaksi']));
    BarisDetail('Biaya Operasional', Esc($DataTransaksi['nama_biaya_operasional']));
    BarisDetail('Total Transaksi', TampilJumlahKas($DataTransaksi['jumlah']));
    BarisDetail('Sudah Dibayar', TampilJumlahKas($DataTransaksi['pembayaran']));
    BarisDetail('Sisa Utang', '<b>' . TampilJumlahKas($DataTransaksi['selisih']) . '</b>');
    BarisDetail('Status', LabelStatusOperasional($DataTransaksi));
    if ($DataTransaksi['status'] === 'Utang' && !empty($DataTransaksi['tanggal_tempo'])) {
        BarisDetail('Tanggal Tempo', Esc(TampilTanggal($DataTransaksi['tanggal_tempo'])));
    }

    // Tombol membuka sub modal melalui TransaksiOperasional.js agar modal ini tetap terbuka
    $tombol = fn($modal, $id, $kelas, $isi, $judul) => '<button type="button" class="btn btn-sm ' . $kelas . ' tombol-pembayaran" data-modal="#' . $modal . '" data-id="' . (int)$id . '" title="' . $judul . '">' . $isi . '</button>';
?>
<hr>
<div class="row mb-2 align-items-center" id="PembayaranAktif" data-id="<?php echo $id_transaksi; ?>">
    <div class="col-6"><b>Riwayat Pembayaran</b></div>
    <div class="col-6 text-end">
        <?php echo $DataTransaksi['status'] === 'Utang' ? $tombol('ModalTambahPembayaranOperasional', $id_transaksi, 'btn-primary', '<i class="bi bi-plus"></i> Tambah', 'Tambah pembayaran') : ''; ?>
    </div>
</div>
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead>
            <tr>
                <td align="center"><b>No</b></td>
                <td align="left"><b>Tanggal</b></td>
                <td align="left"><b>Metode</b></td>
                <td align="left"><b>Kas</b></td>
                <td align="right"><b>Nominal</b></td>
                <td align="center"><b>Opsi</b></td>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($DaftarBayar)) { ?>
                <tr><td colspan="6" class="text-center text-muted">Belum ada pembayaran</td></tr>
            <?php } ?>
            <?php foreach ($DaftarBayar as $i => $bayar) { ?>
                <tr>
                    <td align="center"><?php echo $i + 1; ?></td>
                    <td align="left"><?php echo Esc(UtcKeLokal($bayar['datetime_pembayaran'], 'd/m/Y H:i T')); ?></td>
                    <td align="left"><?php echo LabelMetode($bayar['metode']); ?></td>
                    <td align="left"><?php echo $bayar['nama_kas'] === null ? '-' : Esc($bayar['nama_kas']); ?></td>
                    <td align="right" class="text-nowrap"><?php echo TampilJumlahKas($bayar['nominal']); ?></td>
                    <td align="center" class="text-nowrap">
                        <?php
                            echo $tombol('ModalEditPembayaranOperasional', $bayar['id_transaksi_pembayaran'], 'btn-outline-secondary btn-floating me-1', '<i class="bi bi-pencil"></i>', 'Edit pembayaran');
                            echo $tombol('ModalHapusPembayaranOperasional', $bayar['id_transaksi_pembayaran'], 'btn-outline-danger btn-floating', '<i class="bi bi-trash"></i>', 'Hapus pembayaran');
                        ?>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>