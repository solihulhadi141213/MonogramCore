<?php
    // Tombol Google hanya tampil jika ada kredensial aktif yang siap dipakai
    include "_Config/SettingGoogle.php";
?>
<div class="card-body">
    <div class="pb-3 text-center">
        <h5 class="card-title fs-4">Login Ke Akun Anda</h5>
        <p class="text-muted small mb-0">Masukkan Email dan Password untuk masuk ke sistem</p>
    </div>
    <form action="javascript:void(0);" class="row g-3" id="ProsesLogin">
        <input type="hidden" name="local_timezone_user" id="local_timezone_user" value="">
        <div class="col-12">
            <label for="email" class="form-label">Email</label>
            <div class="input-group has-validation">
                <span class="input-group-text" id="inputGroupPrepend">
                    <i class="bi bi-envelope"></i>
                </span>
                <input type="email" name="email" class="form-control" id="email" placeholder="nama@email.com" required autofocus>
                <div class="invalid-feedback">Silakan masukkan email Anda.</div>
            </div>
        </div>
        <div class="col-12">
            <label for="password" class="form-label">Password</label>
            <div class="input-group has-validation">
                <span class="input-group-text">
                    <i class="bi bi-lock"></i>
                </span>
                <input type="password" name="password" class="form-control" id="password" placeholder="Masukkan password" required>
                <div class="invalid-feedback">Silakan masukkan password Anda.</div>
            </div>
            <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" value="Tampilkan" id="TampilkanPassword2" name="TampilkanPassword2">
                <label class="form-check-label small text-muted" for="TampilkanPassword2">
                    Tampilkan Password
                </label>
            </div>
        </div>
        <div class="col-12" id="NotifikasiLogin">
            <?php if (!empty($_SESSION['PesanLogin'])) { ?>
                <div class="alert alert-danger text-center mb-0"><?php echo htmlspecialchars($_SESSION['PesanLogin'], ENT_QUOTES, 'UTF-8'); ?></div>
            <?php } ?>
            <?php unset($_SESSION['PesanLogin']); ?>
        </div>
        <div class="col-12">
            <button class="btn btn-primary w-100" type="submit">
                <i class="bi bi-box-arrow-in-right me-1"></i> Login
            </button>
        </div>
        <?php if ($google_siap) { ?>
            <div class="col-12">
                <a class="btn btn-outline-dark w-100" id="LoginGoogle" href="_Page/Login/LoginGoogle.php">
                    <i class="bi bi-google me-1"></i> Login dengan Google
                </a>
            </div>
        <?php } ?>
        <div class="col-12 text-center">
            <p class="small text-muted mb-0">Lupa password? <a href="Login.php?Page=LupaPassword" class="fw-semibold">Reset password</a></p>
        </div>
    </form>
</div>
