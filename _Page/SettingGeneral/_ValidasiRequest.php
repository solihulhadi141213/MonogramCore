<?php
    // Berkas pendukung: memuat konfigurasi serta memeriksa sesi, izin, dan token CSRF sebelum pengaturan disimpan.
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    ob_start();
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    header('Content-Type: application/json; charset=utf-8');

    // Kirim respons JSON lalu hentikan proses
    function JsonResponse($status, $message, $kode = 200)
    {
        if (ob_get_length()) {
            ob_clean();
        }
        http_response_code($kode);
        echo json_encode(['status' => $status, 'message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Validasi sesi, izin, metode, dan token CSRF
    if (empty($SessionIdAkses)) {
        JsonResponse('failed', 'Sesi akses telah berakhir. Silakan login kembali.', 401);
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Pengaturan Umum') !== 'Ada') {
        JsonResponse('failed', 'Anda tidak memiliki izin mengubah pengaturan umum.', 403);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        JsonResponse('failed', 'Metode request tidak diizinkan.', 405);
    }
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        // PHP mengosongkan data form jika ukuran kiriman melebihi post_max_size
        JsonResponse('failed', 'Ukuran file melebihi batas maksimal upload server.', 413);
    }
    if (empty($_SESSION['csrf_token']) || !is_string($_POST['csrf_token'] ?? null) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        JsonResponse('failed', 'Token keamanan tidak valid. Muat ulang halaman dan coba kembali.', 403);
    }
?>
