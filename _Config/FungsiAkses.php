<?php
    // Mengambil informasi user yang sedang login dalam 1 query menggunakan prepared statement
    $SessionNama           = "";
    $SessionKontakAkses    = "";
    $SessionEmailAkses     = "";
    $SessionGambar         = "No-Image.png";
    $SessionLevelAkses     = "";
    $SessionDatetimeDaftar = "";
    $SessionDatetimeUpdate = "";
    $SessionAkses          = $SessionModeAkses ?? "";

    if (!empty($Conn) && !empty($SessionIdAkses)) {
        $stmtAkses = $Conn->prepare("SELECT nama_akses, kontak_akses, email_akses, image_akses, akses, datetime_daftar, datetime_update FROM akses WHERE id_akses = ? LIMIT 1");
        if ($stmtAkses !== false) {
            $stmtAkses->bind_param("i", $SessionIdAkses);
            if ($stmtAkses->execute()) {
                $resultAkses = $stmtAkses->get_result();
                $dataAkses = $resultAkses->fetch_assoc();
                if (!empty($dataAkses)) {
                    $SessionNama           = $dataAkses['nama_akses'] ?? "";
                    $SessionKontakAkses    = $dataAkses['kontak_akses'] ?? "";
                    $SessionEmailAkses     = $dataAkses['email_akses'] ?? "";
                    $SessionGambar         = !empty($dataAkses['image_akses']) ? $dataAkses['image_akses'] : "No-Image.png";
                    $SessionLevelAkses     = $dataAkses['akses'] ?? "";
                    $SessionDatetimeDaftar = $dataAkses['datetime_daftar'] ?? "";
                    $SessionDatetimeUpdate = $dataAkses['datetime_update'] ?? "";
                }
            }
            $stmtAkses->close();
        }
    }
?>
