<?php
    // Berkas pendukung: peringatan pada konfirmasi hapus data yang sudah memiliki transaksi
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Mengembalikan teks peringatan, atau kosong jika belum ada transaksi. Nama tabel dan kolom hanya berasal dari kode program.
    function PeringatanRiwayat($Conn, $tabel, $kolom, $id, $label) {
        $stmt = $Conn->prepare("SELECT COUNT(DISTINCT id_transaksi) AS jumlah FROM `{$tabel}` WHERE `{$kolom}` = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $jumlah = (int)$stmt->get_result()->fetch_assoc()['jumlah'];
        $stmt->close();
        return $jumlah === 0 ? '' : '<b>' . number_format($jumlah, 0, ',', '.') . " transaksi</b> tetap tersimpan, tetapi riwayatnya tidak dapat dibuka lagi dari {$label} ini, walaupun datanya dibuat ulang.<br>";
    }
?>
