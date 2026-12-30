<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Update Fitur Akses';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    $DataFitur      = AmbilDataWajib($Conn, 'akses_fitur', 'id_akses_fitur', 'Data fitur');
    $id_akses_fitur = (int)$DataFitur['id_akses_fitur'];
    include "_InputFitur.php";

    // Perbarui fitur beserta salinannya pada izin pengguna dalam satu transaksi
    $Conn->begin_transaction();
    try {
        $stmt = $Conn->prepare("UPDATE akses_fitur SET kategori = ?, nama = ?, kode = ?, keterangan = ? WHERE id_akses_fitur = ?");
        $stmt->bind_param("ssssi", $kategori, $nama, $kode, $keterangan, $id_akses_fitur);
        $stmt->execute();
        $stmt->close();
        $stmt = $Conn->prepare("UPDATE akses_ijin SET kategori = ?, nama = ?, kode = ? WHERE id_akses_fitur = ?");
        $stmt->bind_param("sssi", $kategori, $nama, $kode, $id_akses_fitur);
        $stmt->execute();
        $stmt->close();
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Edit fitur', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Fitur Akses', 'Edit Fitur Akses');
    PesanBerhasil('NotifikasiEditFitur');
?>
