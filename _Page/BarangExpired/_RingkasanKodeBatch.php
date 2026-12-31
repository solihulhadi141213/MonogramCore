<?php
    // Berkas pendukung: ringkasan kode batch untuk modal detail dan konfirmasi hapus.
    if (empty($DataBatch) || empty($DataBarang)) {
        http_response_code(404);
        exit;
    }
    BarisDetail('Kode Barang', Esc($DataBarang['kode_barang']));
    BarisDetail('Nama Barang', Esc($DataBarang['nama_barang']));
    BarisDetail('Kategori', Esc($DataBarang['kategori_barang']));
    BarisDetail('Kode Batch', Esc($DataBatch['no_batch']));
    BarisDetail('Expired Date', TampilTanggal($DataBatch['expired_date']) . LabelKedaluwarsa($DataBatch));
    BarisDetail('Reminder Date', TampilTanggal($DataBatch['reminder_date']));
    BarisDetail('QTY', FormatAngka($DataBatch['qty_batch']) . ' ' . Esc($DataBarang['satuan_barang']));
    BarisDetail('Status', Esc($DataBatch['status']));
?>
