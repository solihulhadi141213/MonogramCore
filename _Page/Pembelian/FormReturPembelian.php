<?php
    // Validasi izin lalu tampilkan pilihan pembelian yang akan diretur
    $KodeIzin = 'Retur Pembelian';
    include "../Akses/_ValidasiRequest.php";
?>
<div class="mb-3">
    <label for="PembelianRetur">Transaksi Pembelian</label>
    <select class="form-control select2-form" id="PembelianRetur" data-url="_Page/Pembelian/PilihanReturPembelian.php" data-placeholder="Cari kode transaksi, nomor faktur, nama barang, atau supplier" required>
        <option value=""></option>
    </select>
</div>
<div id="IsianReturPembelian">
    <!-- Rincian barang dan isian retur dimuat setelah pembelian dipilih -->
</div>
