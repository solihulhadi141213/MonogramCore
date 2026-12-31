<?php
    // Validasi izin lalu tampilkan isi halaman detail transaksi
    $KodeIzin = 'Detail Pembelian';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";
    $DataPembelian = AmbilPembelianWajib($Conn);
    $waktu         = fn($nilai) => Esc(UtcKeLokal($nilai, 'd/m/Y H:i T'));
    include "_RingkasanPembelian.php";

    // Pembayaran beserta kas yang digunakan
    echo '<hr><h6 class="mb-3"><b>' . ($AdalahPembelian ? 'Pembayaran' : 'Penerimaan Uang') . '</b></h6>';
    $DaftarBayar = AmbilPembayaranOperasional($Conn, (int)$DataPembelian['id_transaksi']);
    if (empty($DaftarBayar)) {
        echo '<p class="text-muted">' . ($AdalahPembelian ? 'Belum ada pembayaran.' : 'Tidak ada uang yang diterima.') . '</p>';
    }
    foreach ($DaftarBayar as $bayar) {
        BarisDetail(UtcKeLokal($bayar['datetime_pembayaran'], 'd/m/Y H:i T'), LabelMetode($bayar['metode']) . ' ' . TampilJumlahKas($bayar['nominal'])
            . ($bayar['nama_kas'] === null ? '' : '<br><small>' . ($AdalahPembelian ? 'Keluar dari ' : 'Masuk ke ') . Esc($bayar['nama_kas']) . '</small>'));
    }

    // Retur dari pembelian ini, atau pembelian asal jika transaksi ini adalah retur
    if ($AdalahPembelian || !empty($DaftarRetur)) {
        echo '<hr><h6 class="mb-3"><b>' . ($AdalahPembelian ? 'Retur Pembelian' : 'Pembelian Asal') . '</b></h6>';
    }
    if ($AdalahPembelian && empty($DaftarRetur)) {
        echo '<p class="text-muted">Belum ada retur.</p>';
    }
    foreach ($DaftarRetur as $retur) {
        BarisDetail($waktu($retur['datetime_transaksi']), '<a href="javascript:void(0);" class="text-decoration-underline fw-semibold buka-detail-pembelian" data-id="' . (int)$retur['id_transaksi'] . '">' . Esc($retur['kode_transaksi']) . '</a> ' . TampilJumlahKas($retur['jumlah'])
            . '<br><small>' . ($AdalahPembelian ? 'Retur ' : 'Diretur ') . Esc($retur['nama_barang']) . ' ' . FormatAngka($retur['qty']) . ' ' . Esc($retur['satuan']) . '</small>');
    }

    // Pencatat dan perubahan terakhir
    echo '<hr><h6 class="mb-3"><b>Metadata</b></h6>';
    BarisDetail('Dibuat Oleh', Esc($DataPembelian['CreateByName']));
    BarisDetail('Dibuat Pada', $waktu($DataPembelian['CreateAt']));
    BarisDetail('Diubah Oleh', empty($DataPembelian['UpdateByName']) ? '-' : Esc($DataPembelian['UpdateByName']));
    BarisDetail('Diubah Pada', empty($DataPembelian['UpdateAt']) ? '-' : $waktu($DataPembelian['UpdateAt']));
?>
