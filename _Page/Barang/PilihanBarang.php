<?php
    // Sumber data Select2 untuk memilih barang; 10 data per halaman (infinite scroll)
    $KodeIzin = null;
    include "../Akses/_ValidasiRequest.php";

    // Cukup memiliki salah satu izin fitur yang membutuhkan pilihan barang
    $berizin = false;
    foreach (['Tambah Kode Batch', 'Edit Kode Batch', 'Tambah Diskon', 'Edit Diskon', 'Cetak Label Barang', 'Tambah Penjualan', 'Edit Penjualan', 'Tambah Pembelian', 'Edit Pembelian'] as $kode) {
        if (IjinAksesSaya($Conn, $SessionIdAkses, $kode) === 'Ada') {
            $berizin = true;
            break;
        }
    }
    if (!$berizin) {
        http_response_code(403);
        PesanGagal('Maaf, anda tidak memiliki izin melakukan proses ini.');
    }

    // Siapkan kata kunci dan posisi halaman
    $keyword = is_string($_POST['q'] ?? null) ? trim($_POST['q']) : '';
    $cari    = '%' . addcslashes($keyword, '%_\\') . '%';
    $page    = is_scalar($_POST['page'] ?? null) ? max(1, min(100000, (int)$_POST['page'])) : 1;
    $batas   = 10;
    $posisi  = ($page - 1) * $batas;
    $ambil   = $batas + 1;

    try {
        // Ambil satu data lebih banyak untuk mengetahui apakah masih ada halaman berikutnya
        $stmt = $Conn->prepare("SELECT id_barang, kode_barang, nama_barang FROM barang WHERE kode_barang LIKE ? OR nama_barang LIKE ? ORDER BY nama_barang ASC, id_barang ASC LIMIT ?, ?");
        $stmt->bind_param("ssii", $cari, $cari, $posisi, $ambil);
        $stmt->execute();
        $baris = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } catch (Throwable $e) {
        http_response_code(500);
        PesanErrorServer('Pilihan barang', $e);
    }

    // Susun respons sesuai format Select2
    $hasil = array_map(fn($data) => [
        'id'   => (int)$data['id_barang'],
        'text' => $data['kode_barang'] . ' - ' . $data['nama_barang']
    ], array_slice($baris, 0, $batas));
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['results' => $hasil, 'pagination' => ['more' => count($baris) > $batas]], JSON_INVALID_UTF8_SUBSTITUTE);
?>
