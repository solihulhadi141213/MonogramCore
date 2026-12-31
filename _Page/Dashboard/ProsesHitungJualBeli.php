<?php
    // Hanya untuk pengguna yang sudah login
    include "_ValidasiSesi.php";

    // Tentukan zona waktu dari sudut pandang user (session atau request)
    $rawTimezone = $_POST['timezone'] ?? ($_SESSION['local_timezone_user'] ?? 'Asia/Jakarta');
    $userTimezone = in_array($rawTimezone, DateTimeZone::listIdentifiers(), true) ? $rawTimezone : 'Asia/Jakarta';

    $userDateTime = new DateTime('now', new DateTimeZone($userTimezone));
    $tahun = $userDateTime->format('Y');

    $bulanNama = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $penjualan = array_fill(0, 12, 0.0);
    $pembelian = array_fill(0, 12, 0.0);

    // Waktu transaksi tersimpan dalam UTC, sehingga batas setiap bulan dihitung dari zona waktu user.
    // Retur mengurangi bulan terjadinya retur, sama seperti kartu jumlah penjualan dan pembelian.
    $stmt = $Conn->prepare("SELECT 
        COALESCE(SUM(CASE kategori_transaksi WHEN 'Penjualan' THEN CAST(jumlah AS SIGNED) WHEN 'Retur Penjualan' THEN -CAST(jumlah AS SIGNED) ELSE 0 END), 0) AS total_penjualan,
        COALESCE(SUM(CASE kategori_transaksi WHEN 'Pembelian' THEN CAST(jumlah AS SIGNED) WHEN 'Retur Pembelian' THEN -CAST(jumlah AS SIGNED) ELSE 0 END), 0) AS total_pembelian
        FROM transaksi
        WHERE datetime_transaksi >= ? AND datetime_transaksi < ?");

    if ($stmt === false) {
        echo json_encode([
            'status' => 'Error',
            'message' => 'Gagal menyiapkan query grafik transaksi.'
        ]);
        exit;
    }

    $utc = new DateTimeZone('UTC');
    for ($idx = 0; $idx < 12; $idx++) {
        $mulai = new DateTime(sprintf('%s-%02d-01 00:00:00', $tahun, $idx + 1), new DateTimeZone($userTimezone));
        $awal  = (clone $mulai)->setTimezone($utc)->format('Y-m-d H:i:s');
        $akhir = $mulai->modify('+1 month')->setTimezone($utc)->format('Y-m-d H:i:s');
        $stmt->bind_param("ss", $awal, $akhir);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $penjualan[$idx] = (float)$row['total_penjualan'];
        $pembelian[$idx] = (float)$row['total_pembelian'];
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
