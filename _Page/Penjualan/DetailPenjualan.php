<?php
    // Validasi izin lalu tampilkan isi halaman detail transaksi
    $KodeIzin = 'Detail Penjualan';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    $DataPenjualan = AmbilPenjualanWajib($Conn);
    $waktu         = fn($nilai) => Esc(UtcKeLokal($nilai, 'd/m/Y H:i T'));
    include "_RingkasanPenjualan.php";

    // Pembayaran beserta kas yang digunakan
    echo '<hr><h6 class="mb-3"><b>' . ($AdalahPenjualan ? 'Pembayaran' : 'Pengembalian Uang') . '</b></h6>';
    $DaftarBayar = AmbilPembayaranOperasional($Conn, (int)$DataPenjualan['id_transaksi']);
    if (empty($DaftarBayar)) {
        echo '<p class="text-muted">' . ($AdalahPenjualan ? 'Belum ada pembayaran.' : 'Tidak ada uang yang dikembalikan.') . '</p>';
    }
    foreach ($DaftarBayar as $bayar) {
        BarisDetail(UtcKeLokal($bayar['datetime_pembayaran'], 'd/m/Y H:i T'), LabelMetode($bayar['metode']) . ' ' . TampilJumlahKas($bayar['nominal'])
            . ($bayar['nama_kas'] === null ? '' : '<br><small>' . ($AdalahPenjualan ? 'Masuk ke ' : 'Keluar dari ') . Esc($bayar['nama_kas']) . '</small>'));
    }

    // Retur dari penjualan ini, atau penjualan asal jika transaksi ini adalah retur
    if ($AdalahPenjualan || !empty($DaftarRetur)) {
        echo '<hr><h6 class="mb-3"><b>' . ($AdalahPenjualan ? 'Retur Penjualan' : 'Penjualan Asal') . '</b></h6>';
    }
    if ($AdalahPenjualan && empty($DaftarRetur)) {
        echo '<p class="text-muted">Belum ada retur.</p>';
    }
    foreach ($DaftarRetur as $retur) {
        BarisDetail($waktu($retur['datetime_transaksi']), '<a href="javascript:void(0);" class="text-decoration-underline fw-semibold buka-detail-penjualan" data-id="' . (int)$retur['id_transaksi'] . '">' . Esc($retur['kode_transaksi']) . '</a> ' . TampilJumlahKas($retur['jumlah'])
            . '<br><small>' . ($AdalahPenjualan ? 'Retur ' : 'Diretur ') . Esc($retur['nama_barang']) . ' ' . FormatAngka($retur['qty']) . ' ' . Esc($retur['satuan']) . ' - ' . Esc($retur['kondisi_barang']) . '</small>');
    }

    // Pencatat dan perubahan terakhir
    echo '<hr><h6 class="mb-3"><b>Metadata</b></h6>';
    BarisDetail('Dibuat Oleh', Esc($DataPenjualan['CreateByName']));
    BarisDetail('Dibuat Pada', $waktu($DataPenjualan['CreateAt']));
    BarisDetail('Diubah Oleh', empty($DataPenjualan['UpdateByName']) ? '-' : Esc($DataPenjualan['UpdateByName']));
    BarisDetail('Diubah Pada', empty($DataPenjualan['UpdateAt']) ? '-' : $waktu($DataPenjualan['UpdateAt']));
?>
