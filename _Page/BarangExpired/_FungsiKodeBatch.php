<?php
    // Berkas pendukung: konstanta dan fungsi fitur Kode Batch.
    // Dimuat setelah ../Barang/_FungsiBarang.php.
    if (!function_exists('BacaTanggal')) {
        http_response_code(404);
        exit;
    }

    // Pilihan status sesuai enum pada tabel barang_bacth
    const STATUS_BATCH = ['Terdaftar', 'Terjual', 'Rusak', 'Hilang', 'Lainnya'];

    // Batch digabung dengan barang agar kode dan nama barang dapat dicari serta diurutkan
    const SUMBER_BATCH = '(SELECT bb.*, b.kode_barang, b.nama_barang, b.satuan_barang FROM barang_bacth bb JOIN barang b ON b.id_barang = bb.id_barang)';

    // Memberi peringatan jika total qty batch berstatus Terdaftar melebihi stok barang; kosong jika sesuai
    function PeringatanStokBatch($Conn, $id_barang) {
        $stmt = $Conn->prepare("SELECT b.nama_barang, b.satuan_barang, b.stok_barang, COALESCE(SUM(bb.qty_batch), 0) AS qty FROM barang b LEFT JOIN barang_bacth bb ON bb.id_barang = b.id_barang AND bb.status = 'Terdaftar' WHERE b.id_barang = ? GROUP BY b.id_barang");
        $stmt->bind_param("i", $id_barang);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (empty($data) || (float)$data['qty'] <= (float)$data['stok_barang']) {
            return '';
        }
        return 'Total batch terdaftar ' . $data['nama_barang'] . ' (' . FormatAngka($data['qty']) . ' ' . $data['satuan_barang'] . ') melebihi stok barang (' . FormatAngka($data['stok_barang']) . ' ' . $data['satuan_barang'] . '). Periksa kembali qty batch atau stoknya.';
    }
?>
