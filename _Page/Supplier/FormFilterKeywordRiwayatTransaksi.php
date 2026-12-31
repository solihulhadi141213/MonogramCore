<?php
    // Isian kata kunci untuk filter riwayat transaksi dan rincian barang, menyesuaikan kolom yang dipilih
    $id      = ($_POST['bagian'] ?? '') === 'rincian' ? 'keyword_riwayat_rincian_transaksi' : 'keyword_riwayat_transaksi';
    $pilihan = [
        'kategori' => ['Pembelian', 'Retur Pembelian'],
        'status'   => ['Lunas', 'Utang']
    ];
    $kolom = is_string($_POST['keyword_by'] ?? null) ? $_POST['keyword_by'] : '';
    if (isset($pilihan[$kolom])) {
        echo '<select name="keyword" id="' . $id . '" class="form-control"><option value="">Pilih</option>';
        foreach ($pilihan[$kolom] as $nilai) {
            echo '<option value="' . $nilai . '">' . $nilai . '</option>';
        }
        echo '</select>';
    } else {
        echo '<input type="' . ($kolom === 'tanggal' ? 'date' : 'text') . '" name="keyword" id="' . $id . '" class="form-control">';
    }
?>