<?php
    // Validasi izin lalu tampilkan ringkasan data yang akan diekspor
    $KodeIzin = 'Export Kas';
    include "../Akses/_ValidasiRequest.php";
    $JumlahData = (int)$Conn->query("SELECT COUNT(*) AS jumlah FROM kas")->fetch_assoc()['jumlah'];
    if ($JumlahData === 0) {
        PesanGagal('Belum ada data kas yang dapat diekspor.');
    }
    BarisDetail('Jumlah Data', $JumlahData . ' Kas');
    BarisDetail('Format', 'Excel (.xlsx)');
?>
<div class="alert alert-info mb-0">
    <small>File berisi seluruh kolom kas. Tiga digit terakhir nomor rekening tetap disensor.</small>
</div>
