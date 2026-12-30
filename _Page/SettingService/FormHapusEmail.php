<?php
    // Validasi izin hapus lalu tampilkan ringkasan data yang akan dihapus.
    $KodeIzin  = 'Hapus Email Gateway';
    $WajibData = true;
    include "_ValidasiRequest.php";
    $csrfToken = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
?>
    <input type="hidden" name="id_setting_email_gateway" value="<?php echo $id_setting_email_gateway; ?>">
    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
    <?php include "_RingkasanEmail.php"; ?>
    <div class="alert alert-danger text-center mt-3">
        <b>Penting!</b><br>
        <?php if ((int)$DataEmail['status'] === 1) { ?>
            Profil ini sedang aktif. Aplikasi tidak dapat mengirim email sampai profil lain diaktifkan.<br>
        <?php } ?>
        Data yang sudah dihapus tidak dapat dikembalikan lagi.<br>
        Apakah anda yakin akan menghapus data tersebut?
    </div>
