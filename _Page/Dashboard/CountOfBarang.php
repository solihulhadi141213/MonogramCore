<?php
    include "../../_Config/Connection.php";
    date_default_timezone_set('Asia/Jakarta');

    $response = [
        "status" => "Error",
        "message" => "Gagal menghitung data barang."
    ];

    $stmt = $Conn->prepare("SELECT COUNT(id_barang) AS jumlah_item, COALESCE(SUM(harga_beli * stok_barang), 0) AS total_rupiah FROM barang");
    if ($stmt !== false && $stmt->execute()) {
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $jumlahItem = (int)($row['jumlah_item'] ?? 0);
        $totalRupiah = (float)($row['total_rupiah'] ?? 0);

        $response = [
            "status" => "Success",
            "message" => "Data Count Barang Berhasil",
            "raw_item_barang" => $jumlahItem,
            "rp_barang" => "Rp " . number_format($totalRupiah, 0, ',', '.'),
            "item_barang" => number_format($jumlahItem, 0, ',', '.') . " Item"
        ];
        $stmt->close();
    }

    echo json_encode($response);
?>
