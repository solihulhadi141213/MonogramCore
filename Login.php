<!DOCTYPE html>
<html lang="id">
    <head>
        <?php
            // Koneksi dan Konfigurasi Umum
            session_start();
            include "_Config/Connection.php";
            include "_Config/GlobalFunction.php";
            include "_Config/SettingGeneral.php";
            $judul_fitur = ['LupaPassword' => 'Lupa Password', 'ResetPassword' => 'Reset Password'][is_string($_GET['Page'] ?? null) ? $_GET['Page'] : ''] ?? 'Login';
            include "_Partial/Head.php";
        ?>
        <!-- Login Page CSS -->
        <link href="assets/css/login.css?v=<?php echo date('YmdHis'); ?>" rel="stylesheet">
    </head>
    <body>
        <main class="landing_background">
            <div class="container">
                <section class="section register min-vh-100 d-flex flex-column align-items-center justify-content-center py-4">
                    <div class="row justify-content-center w-100">
                        <div class="col-xl-4 col-lg-5 col-md-7 col-sm-10 d-flex flex-column align-items-center justify-content-center">
                            <div class="login-logo d-flex justify-content-center w-100 mb-3">
                                <img src="<?php echo $path_logo_landscape; ?>" alt="Logo <?php echo htmlspecialchars(!empty($title_page) ? $title_page : 'Aplikasi', ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="card login-card mb-3">
                                <?php
                                    if (empty($_GET['Page'])) {
                                        include "_Page/Login/Login.php";
                                    } else {
                                        $Page = $_GET['Page'];
                                        if ($Page == "LupaPassword") {
                                            include "_Page/ResetPassword/FormLupaPassword.php";
                                        } elseif ($Page == "ResetPassword") {
                                            include "_Page/ResetPassword/FormResetPassword.php";
                                        } else {
                                            include "_Page/Login/Login.php";
                                        }
                                    }
                                ?>
                            </div>
                            <div class="login-credits text-center mt-2">
                                <div class="copyright">
                                    &copy; 2026 <strong><span>Monogram Core</span></strong>. Hak cipta dilindungi.
                                </div>
                                <div>
                                    Dibuat oleh <strong class="text-decoration-underline">Solihul Hadi</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </main>
        <?php
            include "_Partial/FooterJs.php";
        ?>
        <!-- Login Page JS -->
        <script src="_Page/Login/login.js?v=<?php echo date('YmdHis'); ?>"></script>
    </body>
</html>
