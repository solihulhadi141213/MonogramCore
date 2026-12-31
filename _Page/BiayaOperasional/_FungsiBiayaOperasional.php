<?php
    // Berkas pendukung: fungsi khusus fitur Biaya Operasional
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Mengunci data biaya selama proses berjalan; proses dibatalkan jika data sudah dihapus pengguna lain
    function KunciBiayaOperasional($Conn, $id_biaya_operasional) {
        $stmt = $Conn->prepare("SELECT nama_biaya_operasional FROM biaya_operasional WHERE id_biaya_operasional = ? FOR UPDATE");
        $stmt->bind_param("i", $id_biaya_operasional);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (empty($data)) {
            $Conn->rollback();
            PesanGagal('Biaya operasional tidak ditemukan.');
        }
        return $data['nama_biaya_operasional'];
    }

    // Menyalin nama terakhir ke transaksi yang memakai biaya ini; dijalankan di dalam transaksi database oleh pemanggil
    function SalinNamaKeTransaksi($Conn, $id_biaya_operasional, $nama) {
        $stmt = $Conn->prepare("UPDATE transaksi SET nama_biaya_operasional = ? WHERE id_biaya_operasional = ?");
        $stmt->bind_param("si", $nama, $id_biaya_operasional);
        $stmt->execute();
        $stmt->close();
    }
?>
