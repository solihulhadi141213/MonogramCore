<?php
    // Sumber data Select2 untuk supplier dan keterangan rincian; 10 data per halaman (infinite scroll)
    $KodeIzin = null;
    include "../Akses/_ValidasiRequest.php";
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Tambah Transaksi Operasional') !== 'Ada' && IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Transaksi Operasional') !== 'Ada') {
        http_response_code(403);
        PesanGagal('Maaf, anda tidak memiliki izin melakukan proses ini.');
    }

    // Query hanya berasal dari daftar berikut; rincian diambil secara distinct dari transaksi sebelumnya
    $sumber = [
        'supplier' => "SELECT id_supplier AS id, nama_supplier AS text FROM supplier WHERE nama_supplier LIKE ? ORDER BY nama_supplier ASC, id_supplier ASC LIMIT ?, 11",
        'rincian'  => "SELECT MIN(rincian) AS id, MIN(rincian) AS text FROM transaksi_rincian_operasional WHERE rincian LIKE ? GROUP BY rincian ORDER BY 1 ASC LIMIT ?, 11"
    ];
    $jenis = $_GET['jenis'] ?? '';
    if (!is_string($jenis) || !isset($sumber[$jenis])) {
        http_response_code(404);
        PesanGagal('Jenis pilihan tidak dikenal.');
    }
    $cari   = '%' . addcslashes(is_string($_POST['q'] ?? null) ? trim($_POST['q']) : '', '%_\\') . '%';
    $page   = is_scalar($_POST['page'] ?? null) ? max(1, min(100000, (int)$_POST['page'])) : 1;
    $posisi = ($page - 1) * 10;

    try {
        // Satu data lebih banyak diambil untuk mengetahui apakah masih ada halaman berikutnya
        $stmt = $Conn->prepare($sumber[$jenis]);
        $stmt->bind_param("si", $cari, $posisi);
        $stmt->execute();
        $baris = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } catch (Throwable $e) {
        http_response_code(500);
        PesanErrorServer('Pilihan transaksi operasional', $e);
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['results' => array_slice($baris, 0, 10), 'pagination' => ['more' => count($baris) > 10]], JSON_INVALID_UTF8_SUBSTITUTE);
?>
