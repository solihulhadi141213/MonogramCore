<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan akun
    $KodeIzin  = 'Ijin Akses Pengguna';
    $WajibCsrf = true;
    include "_ValidasiRequest.php";
    $DataAkses = AmbilDataWajib($Conn, 'akses', 'id_akses', 'Data akun');
    $id_akses  = (int)$DataAkses['id_akses'];
    $DaftarFitur = AmbilFiturDipilih($Conn);

    // Ganti seluruh izin akun dalam satu transaksi
    $Conn->begin_transaction();
    try {
        GantiIzinAkun($Conn, $id_akses, $DaftarFitur);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Ubah izin akun', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Akses', 'Ubah Izin Akses');
    PesanBerhasil('NotifikasiUbahIzinAkses');
?>
