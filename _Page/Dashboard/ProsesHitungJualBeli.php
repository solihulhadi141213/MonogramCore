<?php
    session_start();
    include "../../_Config/Connection.php";

    // Tentukan zona waktu dari sudut pandang user (session atau request)
    $rawTimezone = $_POST['timezone'] ?? ($_SESSION['local_timezone_user'] ?? 'Asia/Jakarta');
    $userTimezone = in_array($rawTimezone, DateTimeZone::listIdentifiers(), true) ? $rawTimezone : 'Asia/Jakarta';

    $userDateTime = new DateTime('now', new DateTimeZone($userTimezone));
    $tahun = $userDateTime->format('Y');

    $bulanNama = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $penjualan = array_fill(0, 12, 0.0);
    $pembelian = array_fill(0, 12, 0.0);

    $stmt = $Conn->prepare("SELECT 
        MONTH(tanggal) AS bulan,
        COALESCE(SUM(CASE WHEN kategori = 'Penjualan' THEN total ELSE 0 END), 0) AS total_penjualan,
        COALESCE(SUM(CASE WHEN kategori = 'Pembelian' THEN total ELSE 0 END), 0) AS total_pembelian
        FROM transaksi_jual_beli
        WHERE YEAR(tanggal) = ?
        GROUP BY MONTH(tanggal)");

    if ($stmt === false) {
        echo json_encode([
            'status' => 'Error',
            'message' => 'Gagal menyiapkan query grafik transaksi.'
        ]);
        exit;
    }

    $stmt->bind_param("s", $tahun);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $idx = (int)$row['bulan'] - 1;
        if ($idx >= 0 && $idx < 12) {
            $penjualan[$idx] = (float)($row['total_penjualan'] ?? 0);
            $pembelian[$idx] = (float)($row['total_pembelian'] ?? 0);
        }
    }
    $stmt->close();

    echo json_encode([
        'status' => 'Success',
        'tahun' => $tahun,
        'timezone' => $userTimezone,
        'categories' => $bulanNama,
        'penjualan' => $penjualan,
        'pembelian' => $pembelian
    ]);
?>
