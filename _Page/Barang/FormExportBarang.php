<?php
    // Validasi izin lalu tampilkan ringkasan data yang akan diekspor
    $KodeIzin = 'Export Barang';
    include "../Akses/_ValidasiRequest.php";
    $JumlahData = (int)$Conn->query("SELECT COUNT(*) AS jumlah FROM barang")->fetch_assoc()['jumlah'];
    if ($JumlahData === 0) {
        PesanGagal('Belum ada data barang yang dapat diekspor.');
    }
    BarisDetail('Jumlah Data', number_format($JumlahData, 0, ',', '.') . ' Barang');
    BarisDetail('Format', 'Excel (.xlsx)');
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') !== 'Ada') {
        echo '<div class="alert alert-info mb-0"><small>Kolom Harga Pokok tidak disertakan karena anda tidak memiliki izin melihatnya.</small></div>';
    }
?>
