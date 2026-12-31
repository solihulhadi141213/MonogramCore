<?php
    // Validasi izin lalu tampilkan ringkasan data yang akan diekspor
    $KodeIzin = 'Export Kode Batch';
    include "../Akses/_ValidasiRequest.php";
    $JumlahData = (int)$Conn->query("SELECT COUNT(*) AS jumlah FROM barang_bacth")->fetch_assoc()['jumlah'];
    if ($JumlahData === 0) {
        PesanGagal('Belum ada data kode batch yang dapat diekspor.');
    }
    BarisDetail('Jumlah Data', number_format($JumlahData, 0, ',', '.') . ' Kode Batch');
    BarisDetail('Format', 'Excel (.xlsx)');
?>
