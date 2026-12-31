<?php
    // Berkas pendukung: ringkasan rincian barang untuk modal detail dan konfirmasi hapus.
    if (empty($DataRincian)) {
        http_response_code(404);
        exit;
    }
    $SudahDihitung = $DataRincian['id_stok_opename_barang'] !== null;
    $LihatHarga    = IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') === 'Ada';
    $satuan        = ' ' . Esc($DataRincian['satuan_barang']);
    BarisDetail('Kode', Esc($DataRincian['kode_barang']));
    BarisDetail('Barang', Esc($DataRincian['nama_barang']));
    if ($LihatHarga) {
        BarisDetail('Harga Pokok', TampilRupiah($DataRincian['harga']));
    }
    BarisDetail('Stock Awal', FormatAngka($DataRincian['stok_awal']) . $satuan);
    if ($SudahDihitung) {
        BarisDetail('Stock Akhir', FormatAngka($DataRincian['stok_akhir']) . $satuan);
        BarisDetail('Selisih', FormatAngka($DataRincian['stok_gap']) . $satuan);
        if ($LihatHarga) {
            BarisDetail('Jumlah', LabelSelisihRupiah($DataRincian['jumlah']));
        }
        BarisDetail('Keterangan', (string)$DataRincian['keterangan'] === '' ? '-' : Esc($DataRincian['keterangan']));
    } else {
        BarisDetail('Status', '<span class="badge bg-secondary">Belum Dihitung</span>');
    }
?>
