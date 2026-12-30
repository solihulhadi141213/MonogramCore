<?php
    // Validasi izin lalu tampilkan ringkasan kas yang akan dihapus
    $KodeIzin = 'Hapus Kas';
    include "../Akses/_ValidasiRequest.php";
    $DataKas = AmbilDataWajib($Conn, 'kas', 'id_kas', 'Data kas');
    echo '<input type="hidden" name="id_kas" value="' . (int)$DataKas['id_kas'] . '">';
    include "_RingkasanKas.php";
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    Data yang dihapus tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus kas tersebut?
</div>
