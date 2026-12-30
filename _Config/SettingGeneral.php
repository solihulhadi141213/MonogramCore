<?php
    // Persiapkan query dengan prepared statement
    $sql = "SELECT * FROM setting_general WHERE id_setting_general = ?";
    $stmt = $Conn->prepare($sql);

    // Bind parameter (tipe data integer "i")
    $id = 1;
    $stmt->bind_param("i", $id);

    // Eksekusi statement
    $stmt->execute();

    // Ambil hasil query
    $result = $stmt->get_result();
    $DataSettingGeneral = $result->fetch_assoc();

    // Simpan hasil ke variabel
    $id_setting_general = $DataSettingGeneral['id_setting_general'] ?? null;
    $title_page         = $DataSettingGeneral['title_page'] ?? null;
    $kata_kunci         = $DataSettingGeneral['kata_kunci'] ?? null;
    $deskripsi          = $DataSettingGeneral['deskripsi'] ?? null;
    $alamat_bisnis      = $DataSettingGeneral['alamat_bisnis'] ?? null;
    $email_bisnis       = $DataSettingGeneral['email_bisnis'] ?? null;
    $telepon_bisnis     = $DataSettingGeneral['telepon_bisnis'] ?? null;
    $logo               = $DataSettingGeneral['logo'] ?? null;
    $logo_landscape     = $DataSettingGeneral['logo_landscape'] ?? null;
    $base_url           = $DataSettingGeneral['base_url'] ?? null;

    // Kata kunci tersimpan sebagai daftar JSON
    $daftar_kata_kunci = json_decode((string)$kata_kunci, true);
    $daftar_kata_kunci = is_array($daftar_kata_kunci) ? array_values(array_filter($daftar_kata_kunci, 'is_string')) : [];

    // Lokasi logo relatif terhadap root aplikasi; logo bawaan dipakai jika belum diatur atau file tidak ada
    $folder_logo         = 'assets/img/Company/';
    $path_logo           = $folder_logo . 'Default-Logo.png';
    $path_logo_landscape = 'assets/img/Ui/logo.png';
    if (!empty($logo) && is_file(dirname(__DIR__) . '/' . $folder_logo . basename($logo))) {
        $path_logo = $folder_logo . rawurlencode(basename($logo));
    }
    if (!empty($logo_landscape) && is_file(dirname(__DIR__) . '/' . $folder_logo . basename($logo_landscape))) {
        $path_logo_landscape = $folder_logo . rawurlencode(basename($logo_landscape));
    }

    // Tutup statement
    $stmt->close();
?>