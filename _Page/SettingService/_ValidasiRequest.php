<?php
    // Berkas pendukung: memuat konfigurasi serta memeriksa sesi, izin, dan token CSRF.
    // Pemanggil mengisi $KodeIzin (wajib) dan $WajibCsrf (true untuk proses perubahan data).
    if (empty($KodeIzin)) {
        http_response_code(404);
        exit;
    }
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    $now = WaktuUtc();

    // Tentukan alasan penolakan, jika ada
    $PesanTolak = '';
    if (empty($SessionIdAkses)) {
        http_response_code(401);
        $PesanTolak = 'Sesi Akses Sudah Berakhir, Silakan Login Ulang';
    } elseif (IjinAksesSaya($Conn, $SessionIdAkses, $KodeIzin) !== 'Ada') {
        http_response_code(403);
        $PesanTolak = 'Maaf anda tidak memiliki ijin melakukan proses ini';
    } elseif (!empty($WajibCsrf) && (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? '')))) {
        http_response_code(403);
        $PesanTolak = 'Token keamanan tidak valid. Muat ulang halaman dan coba kembali.';
    }
    if ($PesanTolak !== '') {
        $PesanTolak = '<small class="text-danger">' . $PesanTolak . '</small>';
        echo $KodeIzin === 'Pengaturan Email Gateway' ? '<tr><td colspan="6" class="text-center">' . $PesanTolak . '</td></tr>' : $PesanTolak;
        exit;
    }

    // Izin password menentukan apakah password dan server tujuan boleh dilihat/diubah
    $IjinKelolaPassword = IjinAksesSaya($Conn, $SessionIdAkses, 'Kelola Password Email Gateway') === 'Ada';

    // Ambil satu profil jika permintaan menyertakan ID
    $DataEmail = null;
    $id_setting_email_gateway = (int)($_POST['id_setting_email_gateway'] ?? 0);
    if ($id_setting_email_gateway > 0) {
        $stmt = $Conn->prepare("SELECT id_setting_email_gateway, email_gateway, password_gateway, url_provider, port_gateway, nama_pengirim, url_service, status FROM setting_email_gateway WHERE id_setting_email_gateway = ? LIMIT 1");
        if ($stmt !== false) {
            $stmt->bind_param("i", $id_setting_email_gateway);
            $stmt->execute();
            $DataEmail = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }
    }
    if (!empty($WajibData) && empty($DataEmail)) {
        echo '<small class="text-danger">Data pengaturan email tidak ditemukan.</small>';
        exit;
    }
?>
