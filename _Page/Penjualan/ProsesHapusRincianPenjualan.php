<?php
    // Validasi izin dan token, lalu hapus satu rincian milik pengguna; tanpa ID berarti mengosongkan semuanya
    $KodeIzin  = 'Tambah Penjualan';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjang.php";
    $id = is_string($_POST['id_transaksi_bulk'] ?? null) ? (int)$_POST['id_transaksi_bulk'] : 0;
    try {
        if (($_POST['semua'] ?? '') === '1') {
            KosongkanKeranjang($Conn, $SessionIdAkses);
        } else {
            $stmt = $Conn->prepare("DELETE FROM transaksi_bulk WHERE id_transaksi_bulk = ? AND id_akses = ? AND kategori = 'Penjualan' AND id_transaksi IS NULL");
            $stmt->bind_param("ii", $id, $SessionIdAkses);
            $stmt->execute();
            $stmt->close();
        }
    } catch (Throwable $e) {
        PesanErrorServer('Hapus rincian penjualan', $e);
    }
    PesanBerhasil('NotifikasiResetPenjualan');
?>
