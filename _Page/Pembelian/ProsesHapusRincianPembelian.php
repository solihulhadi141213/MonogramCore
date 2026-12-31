<?php
    // Validasi izin dan token, lalu hapus satu rincian milik pengguna atau kosongkan semuanya
    $KodeIzin  = empty($_POST['id_transaksi']) ? 'Tambah Pembelian' : 'Edit Pembelian';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjangPembelian.php";
    $id_draft = empty($_POST['id_transaksi']) ? null : (int)AmbilPembelianWajib($Conn)['id_transaksi'];
    $id       = is_string($_POST['id_transaksi_bulk'] ?? null) ? (int)$_POST['id_transaksi_bulk'] : 0;
    try {
        if (($_POST['semua'] ?? '') === '1') {
            KosongkanKeranjang($Conn, $SessionIdAkses, $id_draft, 'Pembelian');
        } else {
            $stmt = $Conn->prepare("DELETE FROM transaksi_bulk WHERE id_transaksi_bulk = ? AND id_akses = ? AND kategori = 'Pembelian' AND id_transaksi <=> ?");
            $stmt->bind_param("iii", $id, $SessionIdAkses, $id_draft);
            $stmt->execute();
            $stmt->close();
        }
    } catch (Throwable $e) {
        PesanErrorServer('Hapus rincian pembelian', $e);
    }
    PesanBerhasil('NotifikasiResetPembelian');
?>
