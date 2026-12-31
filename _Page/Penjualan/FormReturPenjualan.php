<?php
    // Validasi izin lalu tampilkan pilihan penjualan yang akan diretur
    $KodeIzin = 'Retur Penjualan';
    include "../Akses/_ValidasiRequest.php";
?>
<div class="mb-3">
    <label for="PenjualanRetur">Transaksi Penjualan</label>
    <select class="form-control select2-form" id="PenjualanRetur" data-url="_Page/Penjualan/PilihanReturPenjualan.php" data-placeholder="Cari kode transaksi, nama barang, atau nama member" required>
        <option value=""></option>
    </select>
</div>
<div id="IsianReturPenjualan">
    <!-- Rincian barang dan isian retur dimuat setelah penjualan dipilih -->
</div>
