<?php
    // Memulai login dengan Google: siapkan pengaman sesi lalu arahkan browser ke halaman persetujuan Google
    session_start();
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";
    include "../../_Config/SettingGoogle.php";
    header('Cache-Control: no-store');
    if (!$google_siap) {
        $_SESSION['PesanLogin'] = 'Login dengan Google belum tersedia. Silakan hubungi administrator.';
        header('Location: ../../Login.php');
        exit;
    }
    $zona = is_string($_GET['zona'] ?? null) ? $_GET['zona'] : '';

    // Google kembali ke alamat Base URL. Jika aplikasi dibuka dari alamat lain (misalnya 127.0.0.1),
    // pindah dulu ke Base URL agar sesi yang dibuat di sini terbaca saat kembali.
    $tujuan = parse_url($google_base_url);
    $host   = strtolower($tujuan['host'] . (isset($tujuan['port']) ? ':' . $tujuan['port'] : ''));
    if ($host !== preg_replace('/:(80|443)$/', '', strtolower($_SERVER['HTTP_HOST'] ?? '')) && empty($_GET['pindah'])) {
        header('Location: ' . $google_base_url . '/_Page/Login/LoginGoogle.php?' . http_build_query(['pindah' => 1, 'zona' => $zona]));
        exit;
    }

    // state mencegah pemalsuan request, nonce mengikat token pada permintaan ini, verifier mengikat kode pada sesi ini (PKCE)
    $acak = fn() => rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    $_SESSION['login_google'] = ['state' => $acak(), 'nonce' => $acak(), 'verifier' => $acak(), 'waktu' => time(), 'zona' => $zona];
    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id'             => $google_client_id,
        'redirect_uri'          => $google_redirect_uri,
        'response_type'         => 'code',
        'scope'                 => 'openid email',
        'state'                 => $_SESSION['login_google']['state'],
        'nonce'                 => $_SESSION['login_google']['nonce'],
        'code_challenge'        => rtrim(strtr(base64_encode(hash('sha256', $_SESSION['login_google']['verifier'], true)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256',
        'prompt'                => 'select_account'
    ]));
?>
