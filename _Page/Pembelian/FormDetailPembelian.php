<?php
    // Validasi izin lalu tampilkan ringkasan transaksi pada modal detail
    $KodeIzin = 'Detail Pembelian';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";
    $DataPembelian = AmbilPembelianWajib($Conn);

    // ID dibaca oleh tombol Lihat Selengkapnya pada bagian bawah modal
    echo '<input type="hidden" id="IdDetailPembelian" value="' . (int)$DataPembelian['id_transaksi'] . '">';
    include "_RingkasanPembelian.php";
?>
