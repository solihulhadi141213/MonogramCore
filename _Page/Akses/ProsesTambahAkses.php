<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Creat Akses Pengguna';
    $WajibCsrf = true;
    include "_ValidasiRequest.php";
    [$nama, $kontak, $email] = AmbilIdentitasAkun($Conn);
    $level    = AmbilLevelDipilih($Conn);
    $password = BuatHashPassword(AmbilPasswordBaru());
    $foto     = UploadFotoAkun();

    // Simpan akun beserta izin bawaan levelnya dalam satu transaksi
    $Conn->begin_transaction();
    try {
        $now  = WaktuUtc();
        $stmt = $Conn->prepare("INSERT INTO akses (nama_akses, kontak_akses, email_akses, password, image_akses, akses, datetime_daftar, datetime_update) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssss", $nama, $kontak, $email, $password, $foto, $level['akses'], $now, $now);
        $stmt->execute();
        $id_akses = $stmt->insert_id;
        $stmt->close();
        GantiIzinAkun($Conn, $id_akses, FiturEntitas($Conn, $level['uuid_akses_entitas']));
        $Conn->commit();
    } catch (Throwable $e) {
        // Batalkan data dan bersihkan foto yang terlanjur diupload
        $Conn->rollback();
        HapusFotoAkun($foto);
        PesanErrorServer('Tambah akun', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Akses', 'Tambah Akses');
    PesanBerhasil('NotifikasiTambahAkses');
?>
