<?php
    // Validasi izin lalu tampilkan ringkasan transaksi pada modal detail
    $KodeIzin = 'Detail Penjualan';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    $DataPenjualan = AmbilPenjualanWajib($Conn);

    // ID dibaca oleh tombol Lihat Selengkapnya pada bagian bawah modal
    echo '<input type="hidden" id="IdDetailPenjualan" value="' . (int)$DataPenjualan['id_transaksi'] . '">';
    include "_RingkasanPenjualan.php";
?>
