<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Edit Stok Opname';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    [$id_stok_opename, $id_barang] = AmbilIdRincian();

    // Hanya catatan hasil hitung yang dihapus; stok barang tidak diubah
    try {
        $Conn->begin_transaction();
        [, $lama] = KunciRincian($Conn, $id_stok_opename, $id_barang);
        if (empty($lama)) {
            BatalkanTransaksi($Conn, 'Barang ini belum dihitung pada sesi tersebut.');
        }
        JalankanQuery($Conn, "DELETE FROM stok_opename_barang WHERE id_stok_opename_barang = ?", [$lama['id_stok_opename_barang']]);
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Hapus rincian stok opname', $e);
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Stok Opname', 'Hapus Rincian Stok Opname');
    PesanBerhasil('NotifikasiHapusRincianOpname');
?>
