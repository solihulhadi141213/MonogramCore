<?php
    // Berkas pendukung: susunan kolom import kode batch, dipakai bersama oleh template dan proses import.
    if (!defined('STATUS_BATCH')) {
        http_response_code(404);
        exit;
    }

    // Setiap kolom berisi [judul, contoh isi]
    const KOLOM_IMPORT_BATCH = [
        'kode_barang'   => ['Kode Barang', ['DRS-001', 'DRS-001', 'AKS-001']],
        'no_batch'      => ['No Batch', ['BTC-001', 'BTC-002', 'BTC-001']],
        'expired_date'  => ['Expired Date', ['2027-12-31', '2028-06-30', '2028-01-15']],
        'reminder_date' => ['Reminder Date', ['2027-12-01', '2028-06-01', '2027-12-15']],
        'qty_batch'     => ['QTY', [5, 7, 20]],
        'status'        => ['Status', ['Terdaftar', 'Terdaftar', 'Terdaftar']]
    ];
?>
