<?php
    // Sumber data Select2 untuk memilih pembelian yang masih memiliki barang untuk diretur; 10 data per halaman (infinite scroll)
    $KodeIzin = 'Retur Pembelian';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";
    $keyword = is_string($_POST['q'] ?? null) ? trim($_POST['q']) : '';
    $cari    = '%' . addcslashes($keyword, '%_\\') . '%';
    $page    = is_scalar($_POST['page'] ?? null) ? max(1, min(100000, (int)$_POST['page'])) : 1;
    $batas   = 10;
    $posisi  = ($page - 1) * $batas;
    $ambil   = $batas + 1;
    try {
        // Dicari dari kode transaksi, nomor faktur, nama supplier, atau nama barang pada rinciannya
        $stmt = $Conn->prepare("SELECT t.id_transaksi, t.kode_transaksi, t.nomor_faktur, t.nama_supplier, t.datetime_transaksi, t.jumlah FROM transaksi t
            WHERE t.kategori_transaksi = 'Pembelian'
            AND (t.kode_transaksi LIKE ? OR t.nomor_faktur LIKE ? OR t.nama_supplier LIKE ? OR EXISTS (SELECT 1 FROM transaksi_rincian c WHERE c.id_transaksi = t.id_transaksi AND c.nama_barang LIKE ?))
            AND EXISTS (SELECT 1 FROM transaksi_rincian r WHERE r.id_transaksi = t.id_transaksi AND r.qty > (
                SELECT COALESCE(SUM(rr.qty), 0) FROM transaksi_retur tr JOIN transaksi_rincian rr ON rr.id_transaksi = tr.id_transaksi_retur WHERE tr.id_transaksi_rincian = r.id_transaksi_rincian))
            ORDER BY t.datetime_transaksi DESC, t.id_transaksi DESC LIMIT ?, ?");
        $stmt->bind_param("ssssii", $cari, $cari, $cari, $cari, $posisi, $ambil);
        $stmt->execute();
        $baris = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } catch (Throwable $e) {
        http_response_code(500);
        PesanErrorServer('Pilihan retur pembelian', $e);
    }
    $hasil = array_map(fn($data) => [
        'id'   => (int)$data['id_transaksi'],
        'text' => $data['kode_transaksi'] . ' - ' . (trim((string)$data['nama_supplier']) ?: '-') . (trim((string)$data['nomor_faktur']) === '' ? '' : ' - Faktur ' . $data['nomor_faktur']) . ' - ' . UtcKeLokal($data['datetime_transaksi'], 'd/m/Y H:i') . ' - ' . strip_tags(TampilJumlahKas($data['jumlah']))
    ], array_slice($baris, 0, $batas));
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['results' => $hasil, 'pagination' => ['more' => count($baris) > $batas]], JSON_INVALID_UTF8_SUBSTITUTE);
?>
