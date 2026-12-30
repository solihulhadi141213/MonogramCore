<?php
    // Berkas pendukung: memuat konfigurasi serta memeriksa sesi, izin, metode, dan token CSRF.
    // Pemanggil mengisi $KodeIzin (null = cukup login), $WajibCsrf (true untuk perubahan data),
    // dan $KolomTabel (jumlah kolom jika respons berupa baris tabel).
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include __DIR__ . "/../../_Config/Connection.php";
    include __DIR__ . "/../../_Config/GlobalFunction.php";
    include __DIR__ . "/../../_Config/Session.php";
    include __DIR__ . "/_FungsiAkses.php";

    // Tentukan alasan penolakan, jika ada
    $PesanTolak = '';
    if (empty($SessionIdAkses)) {
        http_response_code(401);
        $PesanTolak = 'Sesi akses sudah berakhir. Silakan login ulang.';
    } elseif ($KodeIzin !== null && IjinAksesSaya($Conn, $SessionIdAkses, $KodeIzin) !== 'Ada') {
        http_response_code(403);
        $PesanTolak = 'Maaf, anda tidak memiliki izin melakukan proses ini.';
    } elseif ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        $PesanTolak = 'Metode request tidak diizinkan.';
    } elseif (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        // PHP mengosongkan data form jika ukuran kiriman melebihi post_max_size
        http_response_code(413);
        $PesanTolak = 'Ukuran file melebihi batas maksimal upload server.';
    } elseif (!empty($WajibCsrf) && (empty($_SESSION['csrf_token']) || !is_string($_POST['csrf_token'] ?? null) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']))) {
        http_response_code(403);
        $PesanTolak = 'Token keamanan tidak valid. Muat ulang halaman dan coba kembali.';
    }
    if ($PesanTolak !== '') {
        if (!empty($KolomTabel)) {
            echo '<tr><td colspan="' . (int)$KolomTabel . '" class="text-center"><small class="text-danger">' . $PesanTolak . '</small></td></tr>';
            exit;
        }
        PesanGagal($PesanTolak);
    }
?>
