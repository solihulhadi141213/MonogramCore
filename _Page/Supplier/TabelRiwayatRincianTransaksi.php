<?php
    // Rincian barang per supplier menunggu tabel rincian transaksi yang baru selesai dirancang
    $KolomTabel = 10;
    include "_ValidasiRiwayat.php";
    echo '<tr data-halaman="1" data-jumlah-halaman="1"><td colspan="10" class="text-center"><small class="text-muted">Riwayat rincian barang belum tersedia karena menunggu modul transaksi yang baru.</small></td></tr>';
?>