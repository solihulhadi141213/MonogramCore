<?php
    // Validasi izin lalu tampilkan ringkasan fitur yang akan dihapus
    $KodeIzin = 'Delete Fitur Akses';
    include "../Akses/_ValidasiRequest.php";
    $DataFitur = AmbilDataWajib($Conn, 'akses_fitur', 'id_akses_fitur', 'Data fitur');
    echo '<input type="hidden" name="id_akses_fitur" value="' . (int)$DataFitur['id_akses_fitur'] . '">';
    include "_RingkasanFitur.php";
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    Izin fitur ini akan ikut terhapus dari semua pengguna dan level akses, dan tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus fitur tersebut?
</div>
