<?php
    include "../../_Config/Connection.php";
    date_default_timezone_set('Asia/Jakarta');

    $response = [
        "status" => "Error",
        "message" => "Gagal menghitung data pembelian."
    ];

    $stmt = $Conn->prepare("SELECT 
        SUM(CASE WHEN kategori_transaksi = 'Pembelian' THEN 1 ELSE 0 END) AS jumlah_record,
        COALESCE(SUM(CASE WHEN kategori_transaksi = 'Pembelian' THEN jumlah ELSE 0 END), 0) AS total_pembelian,
        COALESCE(SUM(CASE WHEN kategori_transaksi = 'Retur Pembelian' THEN jumlah ELSE 0 END), 0) AS total_retur
        FROM transaksi");
    if ($stmt !== false && $stmt->execute()) {
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $jumlahRecord = (int)($row['jumlah_record'] ?? 0);
        $bersih = (float)($row['total_pembelian'] ?? 0) - (float)($row['total_retur'] ?? 0);

        $response = [
            "status" => "Success",
            "message" => "Data Count Pembelian Berhasil",
            "raw_nominal_pembelian" => $bersih,
            "put_nominal_pembelian" => number_format($bersih, 0, ',', '.'),
            "put_record_pembelian" => number_format($jumlahRecord, 0, ',', '.')
        ];
        $stmt->close();
    }

    echo json_encode($response);
?>
