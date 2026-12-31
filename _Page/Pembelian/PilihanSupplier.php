<?php
    // Sumber data Select2 untuk memilih supplier; 10 data per halaman (infinite scroll)
    $KodeIzin = null;
    include "../Akses/_ValidasiRequest.php";
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Tambah Pembelian') !== 'Ada' && IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Pembelian') !== 'Ada') {
        http_response_code(403);
        PesanGagal('Maaf, anda tidak memiliki izin melakukan proses ini.');
    }
    $keyword = is_string($_POST['q'] ?? null) ? trim($_POST['q']) : '';
    $cari    = '%' . addcslashes($keyword, '%_\\') . '%';
    $page    = is_scalar($_POST['page'] ?? null) ? max(1, min(100000, (int)$_POST['page'])) : 1;
    $batas   = 10;
    $posisi  = ($page - 1) * $batas;
    $ambil   = $batas + 1;
    try {
        // Ambil satu data lebih banyak untuk mengetahui apakah masih ada halaman berikutnya
        $stmt = $Conn->prepare("SELECT id_supplier, nama_supplier, kontak_supplier FROM supplier WHERE nama_supplier LIKE ? OR kontak_supplier LIKE ? ORDER BY nama_supplier ASC, id_supplier ASC LIMIT ?, ?");
        $stmt->bind_param("ssii", $cari, $cari, $posisi, $ambil);
        $stmt->execute();
        $baris = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } catch (Throwable $e) {
        http_response_code(500);
        PesanErrorServer('Pilihan supplier', $e);
    }

    // Kontak disensor dan hanya membantu membedakan nama yang sama
    $hasil = array_map(fn($data) => [
        'id'   => (int)$data['id_supplier'],
        'text' => $data['nama_supplier'] . (trim((string)$data['kontak_supplier']) === '' ? '' : ' (' . SensorNomor($data['kontak_supplier']) . ')')
    ], array_slice($baris, 0, $batas));
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['results' => $hasil, 'pagination' => ['more' => count($baris) > $batas]], JSON_INVALID_UTF8_SUBSTITUTE);
?>
