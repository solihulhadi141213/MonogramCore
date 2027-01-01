<?php
    // Validasi izin lalu tampilkan ringkasan kredensial Google yang akan dihapus
    $KodeIzin = 'Hapus Kredensial Google';
    include "../Akses/_ValidasiRequest.php";
    $DataSettingGoogle = AmbilDataWajib($Conn, 'setting_google', 'id_setting_google', 'Kredensial Google');
    echo '<input type="hidden" name="id_setting_google" value="' . (int)$DataSettingGoogle['id_setting_google'] . '">';
    include "_RingkasanSettingGoogle.php";
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    <?php if ((int)$DataSettingGoogle['status'] === 1) { ?>
        Kredensial ini sedang <b>aktif</b>. Setelah dihapus, login dengan Google tidak tersedia sampai kredensial lain diaktifkan.<br>
    <?php } ?>
    Data yang dihapus tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus kredensial Google tersebut?
</div>
