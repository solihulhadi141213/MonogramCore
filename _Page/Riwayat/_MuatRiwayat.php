<?php
    // Berkas pendukung: menentukan riwayat dari request, lalu memeriksa sesi, izin, token CSRF, dan datanya
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include "_FungsiRiwayat.php";
    $Riwayat = AmbilRiwayat($_POST['halaman'] ?? null);

    // Riwayat yang tidak dikenal ditolak setelah sesi diperiksa
    $KodeIzin = $Riwayat['izin'] ?? null;
    include "../Akses/_ValidasiRequest.php";
    if ($Riwayat === null) {
        PesanGagal('Riwayat tidak ditemukan.');
    }
    $Riwayat = TerapkanIzinRiwayat($Conn, $SessionIdAkses, $Riwayat);
    $id = is_string($_POST['id'] ?? null) && ctype_digit($_POST['id']) ? $_POST['id'] : '0';
    $Riwayat['data'] = AmbilBaris($Conn, $Riwayat['tabel'], $Riwayat['kolomId'], $id);
    if (empty($Riwayat['data'])) {
        PesanGagal('Data tidak ditemukan. Muat ulang halaman dan coba kembali.');
    }

    // Tambahkan keterangan dari tabel lain jika diperlukan, misalnya nama barang pada kode batch
    if (isset($Riwayat['lengkapi'])) {
        $Riwayat['data'] = $Riwayat['lengkapi']($Conn, $Riwayat['data']);
    }

    // Tab yang tidak dikenal diganti dengan tab pertama
    $NamaTab = $_POST['tab'] ?? '';
    $NamaTab = is_string($NamaTab) && isset($Riwayat['tab'][$NamaTab]) ? $NamaTab : array_key_first($Riwayat['tab']);
?>
