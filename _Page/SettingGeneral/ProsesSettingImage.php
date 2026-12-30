<?php
    // Muat konfigurasi dan pastikan permintaan sah
    include "_ValidasiRequest.php";

    // Aturan upload logo
    $FolderLogo = __DIR__ . '/../../assets/img/Company/';
    $UkuranMaksimal = 2 * 1024 * 1024;
    $FormatDiizinkan = [
        'image/jpeg' => ['jpg', IMAGETYPE_JPEG],
        'image/png'  => ['png', IMAGETYPE_PNG],
        'image/gif'  => ['gif', IMAGETYPE_GIF],
        'image/webp' => ['webp', IMAGETYPE_WEBP]
    ];

    // Validasi setiap file yang dipilih; salah satu logo boleh dikosongkan
    $LogoBaru = [];
    foreach (['logo' => 'Logo 1:1', 'logo_landscape' => 'Logo landscape'] as $kolom => $label) {
        $File = $_FILES[$kolom] ?? null;
        if ($File === null || $File['error'] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if (is_array($File['error'])) {
            JsonResponse('failed', $label . ': kiriman file tidak valid.');
        }
        if ($File['error'] === UPLOAD_ERR_INI_SIZE || $File['error'] === UPLOAD_ERR_FORM_SIZE || $File['size'] > $UkuranMaksimal) {
            JsonResponse('failed', $label . ': ukuran file maksimal 2 MB.');
        }
        if ($File['error'] !== UPLOAD_ERR_OK || $File['size'] <= 0 || !is_uploaded_file($File['tmp_name'])) {
            JsonResponse('failed', $label . ': file gagal diupload. Silakan coba kembali.');
        }

        // Tentukan format dari isi file, bukan dari nama file pengirim
        $TipeMime = mime_content_type($File['tmp_name']);
        $InfoGambar = @getimagesize($File['tmp_name']);
        if (!isset($FormatDiizinkan[$TipeMime]) || $InfoGambar === false || $InfoGambar[2] !== $FormatDiizinkan[$TipeMime][1]) {
            JsonResponse('failed', $label . ': format file hanya boleh JPG, PNG, GIF, atau WEBP.');
        }

        // Pastikan rasio gambar sesuai peruntukannya (toleransi 5% untuk logo 1:1)
        [$Lebar, $Tinggi] = $InfoGambar;
        if ($Lebar < 1 || $Tinggi < 1) {
            JsonResponse('failed', $label . ': ukuran gambar tidak valid.');
        }
        if ($kolom === 'logo' && abs($Lebar - $Tinggi) > 0.05 * max($Lebar, $Tinggi)) {
            JsonResponse('failed', 'Logo 1:1 harus berbentuk persegi. Ukuran gambar Anda ' . $Lebar . ' x ' . $Tinggi . ' piksel.');
        }
        if ($kolom === 'logo_landscape' && $Lebar <= $Tinggi) {
            JsonResponse('failed', 'Logo landscape harus lebih lebar daripada tingginya. Ukuran gambar Anda ' . $Lebar . ' x ' . $Tinggi . ' piksel.');
        }
        $LogoBaru[$kolom] = ['tmp' => $File['tmp_name'], 'nama' => bin2hex(random_bytes(16)) . '.' . $FormatDiizinkan[$TipeMime][0]];
    }
    if (empty($LogoBaru)) {
        JsonResponse('failed', 'Silakan pilih minimal satu file logo.');
    }

    $FileTersimpan = [];
    try {
        // Logo ditempelkan pada data pengaturan yang sudah ada
        $LogoLama = $Conn->query("SELECT logo, logo_landscape FROM setting_general WHERE id_setting_general = 1")->fetch_assoc();
        if (empty($LogoLama)) {
            JsonResponse('failed', 'Simpan Informasi Butik terlebih dahulu sebelum mengupload logo.');
        }

        // Pindahkan file dengan nama unik ke folder logo perusahaan
        foreach ($LogoBaru as $Data) {
            if (!move_uploaded_file($Data['tmp'], $FolderLogo . $Data['nama'])) {
                throw new RuntimeException('File logo gagal dipindahkan ke folder tujuan.');
            }
            $FileTersimpan[] = $FolderLogo . $Data['nama'];
        }

        // Kolom yang tidak diganti tetap memakai nilai lama
        $NamaLogo = $LogoBaru['logo']['nama'] ?? $LogoLama['logo'];
        $NamaLandscape = $LogoBaru['logo_landscape']['nama'] ?? $LogoLama['logo_landscape'];
        $stmt = $Conn->prepare("UPDATE setting_general SET logo = ?, logo_landscape = ? WHERE id_setting_general = 1");
        $stmt->bind_param("ss", $NamaLogo, $NamaLandscape);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        // Bersihkan file baru jika database gagal diperbarui
        foreach ($FileTersimpan as $Lokasi) {
            @unlink($Lokasi);
        }
        error_log('Setting logo: ' . $e->getMessage());
        JsonResponse('failed', 'Terjadi kesalahan pada server saat menyimpan logo.', 500);
    }

    // Hapus file logo lama yang sudah digantikan, kecuali logo bawaan
    foreach (array_keys($LogoBaru) as $kolom) {
        $NamaLama = basename((string)$LogoLama[$kolom]);
        if ($NamaLama !== '' && $NamaLama !== 'Default-Logo.png' && is_file($FolderLogo . $NamaLama)) {
            @unlink($FolderLogo . $NamaLama);
        }
    }

    // Catat log dan siapkan notifikasi yang tampil setelah halaman dimuat ulang
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Setting General', 'Simpan Logo Perusahaan');
    $_SESSION['NotifikasiSwal'] = 'Simpan Logo Perusahaan Berhasil';
    JsonResponse('success', 'Logo perusahaan berhasil diperbarui.');
?>
