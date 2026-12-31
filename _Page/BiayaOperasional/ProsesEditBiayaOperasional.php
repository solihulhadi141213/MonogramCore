<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Edit Biaya Operasional';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiBiayaOperasional.php";
    $DataBiayaOperasional = AmbilDataWajib($Conn, 'biaya_operasional', 'id_biaya_operasional', 'Biaya operasional');
    $id_biaya_operasional = (int)$DataBiayaOperasional['id_biaya_operasional'];
    include "_InputBiayaOperasional.php";

    // Simpan data dan perbarui nama pada transaksi dalam satu proses
    try {
        $Conn->begin_transaction();
        KunciBiayaOperasional($Conn, $id_biaya_operasional);
        $stmt = $Conn->prepare("UPDATE biaya_operasional SET nama_biaya_operasional = ?, kategori_biaya_operasional = ?, deskripsi_biaya_operasional = ? WHERE id_biaya_operasional = ?");
        $stmt->bind_param("sssi", $nama_biaya_operasional, $kategori_biaya_operasional, $deskripsi_biaya_operasional, $id_biaya_operasional);
        $stmt->execute();
        $stmt->close();
        SalinNamaKeTransaksi($Conn, $id_biaya_operasional, $nama_biaya_operasional);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        // Kode 1062: nama yang sama baru saja disimpan pengguna lain
        if ($e->getCode() === 1062) {
            PesanGagal('Biaya operasional tersebut sudah terdaftar.');
        }
        PesanErrorServer('Edit biaya operasional', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Biaya Operasional', 'Edit Biaya Operasional');
    PesanBerhasil('NotifikasiEditBiayaOperasional');
?>
