<?php
    // Muat konfigurasi dan pastikan permintaan sah
    include "_ValidasiRequest.php";

    // Tangkap data form
    $input = [];
    foreach (['title_page', 'kata_kunci', 'deskripsi', 'alamat_bisnis', 'email_bisnis', 'telepon_bisnis', 'base_url'] as $kolom) {
        $input[$kolom] = is_string($_POST[$kolom] ?? null) ? trim($_POST[$kolom]) : '';
    }
    $input['base_url'] = rtrim($input['base_url'], '/');

    // Validasi data wajib
    $wajib = [
        'title_page'     => 'Nama butik',
        'deskripsi'      => 'Deskripsi butik',
        'alamat_bisnis'  => 'Alamat operasional',
        'email_bisnis'   => 'Email perusahaan',
        'telepon_bisnis' => 'Kontak WA/Telepon',
        'base_url'       => 'Base URL'
    ];
    foreach ($wajib as $kolom => $label) {
        if ($input[$kolom] === '') {
            JsonResponse('failed', $label . ' tidak boleh kosong.');
        }
    }

    // Validasi panjang dan format
    if (mb_strlen($input['title_page'], 'UTF-8') > 50) {
        JsonResponse('failed', 'Nama butik maksimal 50 karakter.');
    }
    if (mb_strlen($input['deskripsi'], 'UTF-8') > 1000 || mb_strlen($input['alamat_bisnis'], 'UTF-8') > 1000) {
        JsonResponse('failed', 'Deskripsi dan alamat masing-masing maksimal 1000 karakter.');
    }
    if (strlen($input['email_bisnis']) > 255 || filter_var($input['email_bisnis'], FILTER_VALIDATE_EMAIL) === false) {
        JsonResponse('failed', 'Format email perusahaan tidak valid.');
    }
    if (!preg_match('/^[0-9+() \-]{6,20}$/', $input['telepon_bisnis'])) {
        JsonResponse('failed', 'Kontak WA/Telepon harus 6-20 karakter dan hanya berisi angka, spasi, +, -, atau tanda kurung.');
    }
    if (strlen($input['base_url']) > 255
        || !preg_match('/^https?:\/\//i', $input['base_url'])
        || filter_var($input['base_url'], FILTER_VALIDATE_URL) === false
        || strpbrk($input['base_url'], '?#') !== false) {
        JsonResponse('failed', 'Format Base URL tidak valid. Contoh: http://localhost/MonogramCore');
    }

    // Ubah kata kunci yang dipisahkan koma menjadi daftar JSON tanpa duplikat
    $daftarKataKunci = [];
    foreach (explode(',', $input['kata_kunci']) as $kata) {
        $kata = trim($kata);
        if ($kata === '') {
            continue;
        }
        if (mb_strlen($kata, 'UTF-8') > 50) {
            JsonResponse('failed', 'Setiap kata kunci maksimal 50 karakter.');
        }
        $daftarKataKunci[mb_strtolower($kata, 'UTF-8')] ??= $kata;
    }
    if (count($daftarKataKunci) > 30) {
        JsonResponse('failed', 'Kata kunci maksimal 30 buah.');
    }
    $kataKunciJson = json_encode(array_values($daftarKataKunci), JSON_UNESCAPED_UNICODE);
    if ($kataKunciJson === false) {
        JsonResponse('failed', 'Kata kunci mengandung karakter yang tidak valid.');
    }

    // Simpan pengaturan: tambah jika belum ada, perbarui jika sudah ada; logo diatur melalui form terpisah
    try {
        $stmt = $Conn->prepare("INSERT INTO setting_general
            (id_setting_general, title_page, kata_kunci, deskripsi, alamat_bisnis, email_bisnis, telepon_bisnis, logo, base_url)
            VALUES (1, ?, ?, ?, ?, ?, ?, '', ?)
            ON DUPLICATE KEY UPDATE
                title_page = VALUES(title_page),
                kata_kunci = VALUES(kata_kunci),
                deskripsi = VALUES(deskripsi),
                alamat_bisnis = VALUES(alamat_bisnis),
                email_bisnis = VALUES(email_bisnis),
                telepon_bisnis = VALUES(telepon_bisnis),
                base_url = VALUES(base_url)");
        $stmt->bind_param("sssssss", $input['title_page'], $kataKunciJson, $input['deskripsi'], $input['alamat_bisnis'], $input['email_bisnis'], $input['telepon_bisnis'], $input['base_url']);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        error_log('Setting general: ' . $e->getMessage());
        JsonResponse('failed', 'Terjadi kesalahan pada server saat menyimpan pengaturan.', 500);
    }

    // Catat log dan siapkan notifikasi yang tampil setelah halaman dimuat ulang
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Setting General', 'Simpan Pengaturan Umum');
    $_SESSION['NotifikasiSwal'] = 'Simpan Setting General Berhasil';
    JsonResponse('success', 'Pengaturan umum berhasil disimpan.');
?>
