<?php
    // Validasi izin detail lalu tampilkan ringkasan profil.
    $KodeIzin  = 'Detail Email Gateway';
    $WajibData = true;
    include "_ValidasiRequest.php";
    include "_RingkasanEmail.php";
?>
    <div class="row mb-2">
        <div class="col-4">Password</div>
        <div class="col-8 text-break">
            <span class="text text-muted" id="PasswordEmailTampil">********</span>
            <?php if ($IjinKelolaPassword) { ?>
                <!-- Password baru diambil dari server saat tombol ditekan -->
                <button type="button" class="btn btn-sm btn-outline-secondary btn-floating ms-2" id="TombolLihatPassword" data-id="<?php echo $id_setting_email_gateway; ?>" title="Tampilkan Password" aria-label="Tampilkan Password">
                    <i class="bi bi-eye"></i>
                </button>
            <?php } ?>
        </div>
    </div>
