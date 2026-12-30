<?php
    // Token CSRF untuk melindungi permintaan tautan reset password
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
?>
<div class="card-body">
    <div class="pb-3 text-center">
        <h5 class="card-title fs-4">Lupa Password</h5>
        <p class="text-muted small mb-0">Masukkan email akun Anda untuk menerima tautan reset password</p>
    </div>
    <form action="javascript:void(0);" class="row g-3" id="ProsesLupaPassword">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
        <!-- Zona waktu perangkat, diisi oleh login.js -->
        <input type="hidden" name="local_timezone_user" id="local_timezone_user" value="">
        <div class="col-12">
            <label for="email" class="form-label">Email</label>
            <div class="input-group has-validation">
                <span class="input-group-text">
                    <i class="bi bi-envelope"></i>
                </span>
                <input type="email" name="email" class="form-control" id="email" placeholder="nama@email.com" autocomplete="email" required autofocus>
            </div>
        </div>
        <!-- Notifikasi proses kirim tautan -->
        <div class="col-12" id="NotifikasiLupaPassword"></div>
        <div class="col-12">
            <button class="btn btn-primary w-100" type="submit">
                <i class="bi bi-send me-1"></i> Kirim Tautan
            </button>
        </div>
        <div class="col-12">
            <a href="Login.php" class="btn btn-dark btn-kembali w-100">
                <i class="bi bi-chevron-left me-1"></i> Kembali Ke Login
            </a>
        </div>
    </form>
</div>
