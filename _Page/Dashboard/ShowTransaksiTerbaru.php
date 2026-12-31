<?php
    session_start();
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";

    // Render daftar ringkas transaksi terbaru berdasarkan jenisnya.
    function renderDashboardTransactions($Conn, $sql, $emptyMessage) {
        $stmt = $Conn->prepare($sql);
        if ($stmt === false || !$stmt->execute()) {
            if ($stmt !== false) {
                $stmt->close();
            }
            echo '<li class="list-group-item text-danger small">Gagal memuat data.</li>';
            return;
        }

        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            echo '<li class="list-group-item text-muted small">' . htmlspecialchars($emptyMessage, ENT_QUOTES, 'UTF-8') . '</li>';
        } else {
            while ($row = $result->fetch_assoc()) {
                $kode = htmlspecialchars($row['kode'] ?? '-', ENT_QUOTES, 'UTF-8');
                $nama = htmlspecialchars($row['nama'] ?? '', ENT_QUOTES, 'UTF-8');
                $tanggal = UtcKeLokal($row['tanggal'] ?? '', 'd/m/Y H:i');
                $nominal = 'Rp ' . number_format((float)($row['nominal'] ?? 0), 0, ',', '.');
                echo '<li class="list-group-item dashboard-activity-item">';
                echo '<div class="dashboard-activity-copy"><span class="dashboard-activity-name" title="' . $kode . '">' . ($nama !== '' ? $nama : $kode) . '</span><small>' . $kode . ' · ' . $tanggal . '</small></div>';
                echo '<strong>' . $nominal . '</strong></li>';
            }
        }
        $stmt->close();
    }

    // Ambil maksimal sepuluh transaksi untuk setiap daftar aktivitas.
    ob_start();
    renderDashboardTransactions($Conn, "SELECT kode_transaksi AS kode, kategori_transaksi AS nama, datetime_transaksi AS tanggal, COALESCE(jumlah, 0) AS nominal FROM transaksi WHERE kategori_transaksi = 'Penjualan' ORDER BY datetime_transaksi DESC LIMIT 10", 'Belum ada penjualan.');
    $penjualan = ob_get_clean();

    ob_start();
    renderDashboardTransactions($Conn, "SELECT kode_transaksi AS kode, kategori_transaksi AS nama, datetime_transaksi AS tanggal, COALESCE(jumlah, 0) AS nominal FROM transaksi WHERE kategori_transaksi = 'Pembelian' ORDER BY datetime_transaksi DESC LIMIT 10", 'Belum ada pembelian.');
    $pembelian = ob_get_clean();

    ob_start();
    renderDashboardTransactions($Conn, "SELECT kode_transaksi AS kode, nama_biaya_operasional AS nama, datetime_transaksi AS tanggal, COALESCE(jumlah, 0) AS nominal FROM transaksi WHERE kategori_transaksi = 'Biaya Operasional' ORDER BY datetime_transaksi DESC LIMIT 10", 'Belum ada transaksi operasional.');
    $operasional = ob_get_clean();

    // Peringatkan stok yang sudah menyentuh batas minimum.
    $stok = '';
    $stmtStok = $Conn->prepare("SELECT kode_barang, nama_barang, stok_barang, satuan_barang FROM barang WHERE stok_barang <= stok_minimum ORDER BY stok_barang ASC, nama_barang ASC LIMIT 10");
    if ($stmtStok !== false && $stmtStok->execute()) {
        $resultStok = $stmtStok->get_result();
        if ($resultStok->num_rows === 0) {
            $stok = '<li class="list-group-item text-muted small">Tidak ada barang dengan stok rendah.</li>';
        } else {
            while ($row = $resultStok->fetch_assoc()) {
                $nama = htmlspecialchars($row['nama_barang'] ?? '-', ENT_QUOTES, 'UTF-8');
                $kode = htmlspecialchars($row['kode_barang'] ?? '-', ENT_QUOTES, 'UTF-8');
                $jumlah = number_format((float)($row['stok_barang'] ?? 0), 0, ',', '.') . ' ' . htmlspecialchars($row['satuan_barang'] ?? '', ENT_QUOTES, 'UTF-8');
                $stok .= '<li class="list-group-item dashboard-activity-item"><div class="dashboard-activity-copy"><span class="dashboard-activity-name">' . $nama . '</span><small>' . $kode . '</small></div><strong>' . $jumlah . '</strong></li>';
            }
        }
        $stmtStok->close();
    } else {
        $stok = '<li class="list-group-item text-danger small">Gagal memuat data stok.</li>';
        if ($stmtStok !== false) {
            $stmtStok->close();
        }
    }

    echo json_encode([
        'penjualan' => $penjualan,
        'pembelian' => $pembelian,
        'operasional' => $operasional,
        'stok' => $stok
    ]);
?>
