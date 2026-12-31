<?php
    // Validasi izin lalu tampilkan ringkasan diskon yang akan dihapus
    $KodeIzin = 'Hapus Diskon';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiDiskon.php";
    $DataDiskon = AmbilDataWajib($Conn, 'barang_diskon', 'id_barang_diskon', 'Diskon');
    $DataBarang = AmbilBaris($Conn, 'barang', 'id_barang', (string)$DataDiskon['id_barang']);
    echo '<input type="hidden" name="id_barang_diskon" value="' . (int)$DataDiskon['id_barang_diskon'] . '">';
    include "_RingkasanDiskon.php";
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    Data yang dihapus tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus diskon tersebut?
</div>
