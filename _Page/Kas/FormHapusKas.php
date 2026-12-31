<?php
    // Validasi izin lalu tampilkan ringkasan kas yang akan dihapus
    $KodeIzin = 'Hapus Kas';
    include "../Akses/_ValidasiRequest.php";
    $DataKas = AmbilDataWajib($Conn, 'kas', 'id_kas', 'Data kas');
    echo '<input type="hidden" name="id_kas" value="' . (int)$DataKas['id_kas'] . '">';
    include "_RingkasanKas.php";

    // Kas yang sudah dipakai tidak dapat dihapus; class tolak-hapus dibaca Kas.js untuk menyembunyikan tombol hapus
    $JumlahTransaksi = JumlahTransaksiKas($Conn, (int)$DataKas['id_kas']);
    if ($JumlahTransaksi > 0) {
        echo '<div class="alert alert-warning text-center mt-3 mb-0 tolak-hapus">Kas ini sudah dipakai pada <b>' . number_format($JumlahTransaksi, 0, ',', '.') . ' transaksi</b> sehingga tidak dapat dihapus.</div>';
        exit;
    }
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    Data yang dihapus tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus kas tersebut?
</div>
