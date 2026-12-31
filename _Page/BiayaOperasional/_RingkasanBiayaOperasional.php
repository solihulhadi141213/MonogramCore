<?php
    // Berkas pendukung: ringkasan biaya operasional untuk modal detail dan konfirmasi hapus.
    // Menyediakan $RingkasanTransaksi, yaitu banyaknya transaksi yang memakai biaya ini dan total nominalnya.
    if (empty($DataBiayaOperasional)) {
        http_response_code(404);
        exit;
    }
    $stmt = $Conn->prepare("SELECT COUNT(*) AS jumlah, COALESCE(SUM(jumlah), 0) AS nominal FROM transaksi WHERE id_biaya_operasional = ?");
    $stmt->bind_param("i", $DataBiayaOperasional['id_biaya_operasional']);
    $stmt->execute();
    $RingkasanTransaksi = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $deskripsi = trim((string)$DataBiayaOperasional['deskripsi_biaya_operasional']);
    BarisDetail('Biaya Operasional', Esc($DataBiayaOperasional['nama_biaya_operasional']));
    BarisDetail('Kategori', Esc($DataBiayaOperasional['kategori_biaya_operasional']));
    BarisDetail('Deskripsi', $deskripsi === '' ? '-' : nl2br(Esc($deskripsi)));
    BarisDetail('Dipakai Pada', number_format($RingkasanTransaksi['jumlah'], 0, ',', '.') . ' transaksi');
    BarisDetail('Total Nominal', 'Rp ' . number_format((float)$RingkasanTransaksi['nominal'], 0, ',', '.'));
?>
