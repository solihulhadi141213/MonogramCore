<?php
    // Validasi izin dan token sebelum menyimpan PPN bawaan
    $KodeIzin  = 'Pengaturan Penjualan';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";

    // Periksa input
    $ppn    = $_POST['ppn'] ?? '';
    $persen = is_string($_POST['ppn_set_persen'] ?? null) ? trim($_POST['ppn_set_persen']) : '';
    if (!in_array($ppn, ['Aktif', 'Tidak Aktif'], true)) {
        PesanGagal('Status PPN tidak valid.');
    }
    if (!ctype_digit($persen) || strlen($persen) > 3 || (int)$persen > 100) {
        PesanGagal('Tarif PPN harus berupa bilangan bulat 0 sampai 100.');
    }
    $persen = (int)$persen;
    if ($ppn === 'Aktif' && $persen === 0) {
        PesanGagal('Tarif PPN harus lebih dari 0 jika PPN aktif.');
    }

    // Pengaturan hanya satu baris: diperbarui jika sudah ada, dibuat jika belum
    try {
        $Conn->begin_transaction();
        $lama = $Conn->query("SELECT id_transaksi_setting FROM transaksi_setting ORDER BY id_transaksi_setting ASC LIMIT 1 FOR UPDATE")->fetch_assoc();
        if (empty($lama)) {
            $stmt = $Conn->prepare("INSERT INTO transaksi_setting (ppn, ppn_set_persen) VALUES (?, ?)");
            $stmt->bind_param("si", $ppn, $persen);
        } else {
            $stmt = $Conn->prepare("UPDATE transaksi_setting SET ppn = ?, ppn_set_persen = ? WHERE id_transaksi_setting = ?");
            $stmt->bind_param("sii", $ppn, $persen, $lama['id_transaksi_setting']);
        }
        $stmt->execute();
        $stmt->close();
        addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Penjualan', 'Ubah Pengaturan PPN');
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Pengaturan penjualan', $e);
    }
    PesanBerhasil('NotifikasiPengaturanPenjualan');
?>
