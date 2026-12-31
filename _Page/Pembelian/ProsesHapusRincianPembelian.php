<?php
    // Validasi izin dan token, lalu hapus satu rincian milik pengguna atau kosongkan semuanya
    $KodeIzin  = 'Tambah Pembelian';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjangPembelian.php";
    $id = is_string($_POST['id_transaksi_bulk'] ?? null) ? (int)$_POST['id_transaksi_bulk'] : 0;
    try {
        if (($_POST['semua'] ?? '') === '1') {
            KosongkanKeranjang($Conn, $SessionIdAkses, null, 'Pembelian');
        } else {
            $stmt = $Conn->prepare("DELETE FROM transaksi_bulk WHERE id_transaksi_bulk = ? AND id_akses = ? AND kategori = 'Pembelian' AND id_transaksi IS NULL");
            $stmt->bind_param("ii", $id, $SessionIdAkses);
            $stmt->execute();
            $stmt->close();
        }
    } catch (Throwable $e) {
        PesanErrorServer('Hapus rincian pembelian', $e);
    }
    PesanBerhasil('NotifikasiResetPembelian');
?>
