<?php
    // Berkas pendukung: perhitungan jumlah kas, dipakai fitur Kas dan fitur lain yang mencatat uang masuk atau keluar.
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Rumus jumlah kas: seluruh arah Masuk dikurangi arah Keluar pada tabel transaksi_kas
    const RUMUS_JUMLAH_KAS = "COALESCE(SUM(CASE WHEN tk.arah_kas = 'Masuk' THEN tk.nominal ELSE -tk.nominal END), 0)";

    // Sumber data kas beserta kolom jumlah_kas dan jumlah_catatan untuk tabel dan pilihan kas
    function SumberKas() {
        return "(SELECT k.id_kas, k.nama_kas, k.rekening_bank, k.rekening_no, k.rekening_an,
            (SELECT " . RUMUS_JUMLAH_KAS . " FROM transaksi_kas tk WHERE tk.id_kas = k.id_kas) AS jumlah_kas,
            (SELECT COUNT(*) FROM transaksi_kas tk WHERE tk.id_kas = k.id_kas) AS jumlah_catatan
            FROM kas k)";
    }

    // Menghitung jumlah satu kas; $kecualiTransaksi mengabaikan satu transaksi, misalnya yang sedang diedit
    function JumlahKas($Conn, $id_kas, $kecualiTransaksi = 0) {
        $stmt = $Conn->prepare("SELECT " . RUMUS_JUMLAH_KAS . " AS jumlah FROM transaksi_kas tk WHERE tk.id_kas = ? AND tk.id_transaksi <> ?");
        $stmt->bind_param("ii", $id_kas, $kecualiTransaksi);
        $stmt->execute();
        $jumlah = (int)$stmt->get_result()->fetch_assoc()['jumlah'];
        $stmt->close();
        return $jumlah;
    }

    // Mengunci data kas agar proses lain menunggu, sehingga jumlahnya tidak berubah sampai proses simpan selesai.
    // Harus menjadi query pertama setelah begin_transaction supaya JumlahKas membaca catatan terbaru.
    // Mengembalikan data kas dengan kunci id_kas; kas yang sudah dihapus tidak ikut dikembalikan.
    function KunciKas($Conn, $daftarId) {
        $daftarId = array_values(array_unique(array_map('intval', $daftarId)));
        if (empty($daftarId)) {
            return [];
        }
        $stmt = $Conn->prepare("SELECT * FROM kas WHERE id_kas IN (" . implode(',', array_fill(0, count($daftarId), '?')) . ") ORDER BY id_kas ASC FOR UPDATE");
        $stmt->bind_param(str_repeat('i', count($daftarId)), ...$daftarId);
        $stmt->execute();
        $daftar = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), null, 'id_kas');
        $stmt->close();
        return $daftar;
    }

    // Menghitung banyaknya transaksi yang memakai sebuah kas
    function JumlahTransaksiKas($Conn, $id_kas) {
        $stmt = $Conn->prepare("SELECT COUNT(DISTINCT id_transaksi) AS jumlah FROM transaksi_kas WHERE id_kas = ?");
        $stmt->bind_param("i", $id_kas);
        $stmt->execute();
        $jumlah = (int)$stmt->get_result()->fetch_assoc()['jumlah'];
        $stmt->close();
        return $jumlah;
    }

    // Menampilkan nominal kas; jumlah minus ditandai merah
    function TampilJumlahKas($jumlah) {
        $teks = ($jumlah < 0 ? '-' : '') . 'Rp ' . number_format(abs((float)$jumlah), 0, ',', '.');
        return $jumlah < 0 ? '<span class="text-danger">' . $teks . '</span>' : $teks;
    }
?>
