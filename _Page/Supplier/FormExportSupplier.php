<?php
    // Validasi izin lalu tampilkan ringkasan data yang akan diekspor
    $KodeIzin = 'Export Supplier';
    include "../Akses/_ValidasiRequest.php";
    $JumlahData = (int)$Conn->query("SELECT COUNT(*) AS jumlah FROM supplier")->fetch_assoc()['jumlah'];
    if ($JumlahData === 0) {
        PesanGagal('Belum ada data supplier yang dapat diekspor.');
    }
    BarisDetail('Jumlah Data', $JumlahData . ' Supplier');
    BarisDetail('Format', 'Excel (.xlsx)');
?>
<div class="alert alert-warning mb-0">
    <small>File berisi seluruh kolom supplier, termasuk kontak lengkap dan nomor rekening. Simpan file di tempat yang aman.</small>
</div>
