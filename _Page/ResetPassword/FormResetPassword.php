<?php
    //Waktu sekarang dalam UTC
    $tanggal_sekarang=WaktuUtc();

    //menangkap data dari link
    if(empty($_GET['email'])){
        $validasi_data="Parameter Email Tidak Boleh Kosong! Silahkan gunakan tautan yang benar dan valid dari URL yang telah dikirim pada email anda.";
    }elseif(empty($_GET['token'])){
        $validasi_data="Parameter Token Tidak Boleh Kosong! Silahkan gunakan tautan yang benar dan valid dari URL yang telah dikirim pada email anda.";
    }else{
        //Bersihkan variabel
        $email=validateAndSanitizeInput($_GET['email']);
        $token=validateAndSanitizeInput($_GET['token']);
        $token_hash=hash('sha256', $token);

        //Validasi email dan token pada tabel lupa_password
        $Data=null;
        $stmt=$Conn->prepare("SELECT lupa_password.datetime_expired
            FROM lupa_password
            JOIN akses ON akses.id_akses = lupa_password.id_akses
            WHERE akses.email_akses = ? AND lupa_password.code_unik = ? LIMIT 1");
        if($stmt!==false){
            $stmt->bind_param("ss", $email, $token_hash);
            $stmt->execute();
            $Data=$stmt->get_result()->fetch_assoc();
            $stmt->close();
        }

        //Validasi keberadaan dan masa berlaku tautan
        if(!$Data){
            $validasi_data="Kombinasi Email Dan Token Yang Anda Gunakan Tidak Valid! Silahkan gunakan tautan yang benar dan valid dari URL yang telah dikirim pada email anda.";
        }elseif($Data["datetime_expired"]<$tanggal_sekarang){
            $validasi_data="Tautan yang anda gunakan sudah tidak berlaku! Silahkan kirim ulang tautan lupa password";
        }else{
            $tanggal_expired=$Data["datetime_expired"];
            $validasi_data="Valid";
        }
    }
    if($validasi_data!=="Valid"){
        //Tautan tidak valid, tampilkan alasan dan tombol kembali
        echo '
            <div class="card-body">
                <div class="pb-3 text-center">
                    <h5 class="card-title fs-4">Reset Password</h5>
                </div>
                <div class="alert alert-danger text-center small">'.$validasi_data.'</div>
                <a href="Login.php" class="btn btn-dark btn-kembali w-100">
                    <i class="bi bi-chevron-left me-1"></i> Kembali Ke Login
                </a>
            </div>
        ';
    }else{
        //Token CSRF untuk melindungi proses penyimpanan password baru
        if(empty($_SESSION['csrf_token'])){
            $_SESSION['csrf_token']=bin2hex(random_bytes(32));
        }
        //Tampilkan Form
?>
        <div class="card-body">
            <div class="pb-3 text-center">
                <h5 class="card-title fs-4">Reset Password</h5>
                <p class="text-muted small mb-0">Masukkan password baru untuk akun Anda</p>
            </div>
            <form action="javascript:void(0);" class="row g-3" id="ProsesResetPassword">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="email" value="<?php echo "$email"; ?>">
                <input type="hidden" name="token" value="<?php echo "$token"; ?>">
                <div class="col-12">
                    <div class="alert alert-warning small mb-0">
                        Tautan ini berlaku sampai <b id="WaktuExpiredTautan" data-waktu-utc="<?php echo str_replace(' ', 'T', $tanggal_expired); ?>Z"><?php echo UtcKeLokal($tanggal_expired); ?></b>
                    </div>
                </div>
                <div class="col-12">
                    <label for="PasswordBaru1" class="form-label">Password Baru</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text">
                            <i class="bi bi-lock"></i>
                        </span>
                        <input type="password" name="PasswordBaru1" id="PasswordBaru1" class="form-control" placeholder="6-64 karakter" minlength="<?php echo MINIMAL_PASSWORD; ?>" maxlength="<?php echo MAKSIMAL_PASSWORD; ?>" autocomplete="new-password" required autofocus>
                    </div>
                </div>
                <div class="col-12">
                    <label for="PasswordBaru2" class="form-label">Ulangi Password</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text">
                            <i class="bi bi-lock"></i>
                        </span>
                        <input type="password" name="PasswordBaru2" id="PasswordBaru2" class="form-control" placeholder="Ulangi password baru" minlength="<?php echo MINIMAL_PASSWORD; ?>" maxlength="<?php echo MAKSIMAL_PASSWORD; ?>" autocomplete="new-password" required>
                    </div>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" value="Tampilkan" id="TampilkanUbahPassword" name="TampilkanUbahPassword">
                        <label class="form-check-label small text-muted" for="TampilkanUbahPassword">
                            Tampilkan Password
                        </label>
                    </div>
                </div>
                <div class="col-12">
                    <small class="text-muted"><?php echo ATURAN_PASSWORD; ?></small>
                </div>
                <!-- Notifikasi proses simpan password -->
                <div class="col-12" id="NotifikasiResetPassword"></div>
                <div class="col-12">
                    <button class="btn btn-primary w-100" type="submit">
                        <i class="bi bi-save me-1"></i> Simpan Password
                    </button>
                </div>
                <div class="col-12">
                    <a href="Login.php" class="btn btn-dark btn-kembali w-100">
                        <i class="bi bi-chevron-left me-1"></i> Kembali Ke Login
                    </a>
                </div>
            </form>
        </div>
<?php
    }
?>
