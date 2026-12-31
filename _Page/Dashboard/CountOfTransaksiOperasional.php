<?php
    include "../../_Config/Connection.php";
    date_default_timezone_set('Asia/Jakarta');

    $response = [
        "status" => "Error",
        "message" => "Gagal menghitung transaksi operasional."
    ];

    $stmt = $Conn->prepare("SELECT COUNT(id_transaksi) AS jumlah_record, COALESCE(SUM(jumlah), 0) AS total_jumlah FROM transaksi WHERE kategori_transaksi = 'Biaya Operasional'");
    if ($stmt !== false && $stmt->execute()) {
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $jumlahRecord = (int)($row['jumlah_record'] ?? 0);
        $totalJumlah = (float)($row['total_jumlah'] ?? 0);

        $response = [
            "status" => "Success",
            "message" => "Data Count Transaksi Operasional Berhasil",
            "raw_nominal_transaksi" => $totalJumlah,
            "put_nominal_transaksi" => number_format($totalJumlah, 0, ',', '.'),
            "put_record_transaksi" => number_format($jumlahRecord, 0, ',', '.')
        ];
        $stmt->close();
    }

    echo json_encode($response);
?>
