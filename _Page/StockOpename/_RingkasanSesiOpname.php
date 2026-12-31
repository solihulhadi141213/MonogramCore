<?php
    // Berkas pendukung: ringkasan sesi untuk modal detail, konfirmasi hapus, dan halaman rincian.
    if (empty($DataSesi)) {
        http_response_code(404);
        exit;
    }
    BarisDetail('Tanggal', TampilTanggal($DataSesi['tanggal']));
    BarisDetail('Status', LabelStatusSesi($DataSesi['status']));
    BarisDetail('Jumlah Item', FormatAngka($DataSesi['jumlah_item']) . ' barang');

    // Nilai selisih berasal dari harga pokok sehingga memerlukan izin khusus
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') === 'Ada') {
        BarisDetail('Kelebihan', LabelSelisihRupiah($DataSesi['kelebihan']));
        BarisDetail('Kekurangan', LabelSelisihRupiah($DataSesi['kekurangan']));
    }
?>
