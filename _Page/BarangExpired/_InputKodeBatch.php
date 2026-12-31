<?php
    // Berkas pendukung: validasi input kode batch untuk proses tambah dan edit.
    // Pemanggil mengisi $id_barang_bacth (0 saat tambah) agar data sendiri tidak dianggap duplikat.
    if (!defined('STATUS_BATCH')) {
        http_response_code(404);
        exit;
    }
    $id_barang     = (int)AmbilDataWajib($Conn, 'barang', 'id_barang', 'Barang')['id_barang'];
    $no_batch      = AmbilTeks('no_batch', 'No batch', 50);
    $expired_date  = BacaTanggal($_POST['expired_date'] ?? null);
    $reminder_date = BacaTanggal($_POST['reminder_date'] ?? null);
    if ($expired_date === null || $reminder_date === null) {
        PesanGagal('Expired date dan reminder date wajib diisi dengan tanggal yang benar.');
    }
    if ($reminder_date > $expired_date) {
        PesanGagal('Reminder date tidak boleh melewati expired date.');
    }
    $qty_batch = BacaDesimal($_POST['qty_batch'] ?? null);
    if ($qty_batch === null || $qty_batch <= 0) {
        PesanGagal('QTY harus berupa angka lebih dari nol, maksimal dua angka desimal.');
    }
    $status = $_POST['status'] ?? '';
    if (!in_array($status, STATUS_BATCH, true)) {
        PesanGagal('Status kode batch tidak valid.');
    }

    // Nomor batch hanya perlu unik pada barang yang sama
    $stmt = $Conn->prepare("SELECT 1 FROM barang_bacth WHERE id_barang = ? AND no_batch = ? AND id_barang_bacth <> ? LIMIT 1");
    $stmt->bind_param("isi", $id_barang, $no_batch, $id_barang_bacth);
    $stmt->execute();
    $sudahAda = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    if ($sudahAda) {
        PesanGagal('No batch tersebut sudah terdaftar pada barang ini.');
    }
?>
