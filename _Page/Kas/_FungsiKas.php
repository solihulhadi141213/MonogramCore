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

    // Menyusun pilihan kas; $tanpaCatatan = true hanya menampilkan kas terpilih dan kas yang belum memiliki catatan
    function OpsiKas($Conn, $terpilih = 0, $tanpaCatatan = false) {
        $html = '<option value=""></option>';
        foreach ($Conn->query("SELECT id_kas, nama_kas FROM kas k" . ($tanpaCatatan ? " WHERE k.id_kas = " . (int)$terpilih . " OR NOT EXISTS (SELECT 1 FROM transaksi_kas tk WHERE tk.id_kas = k.id_kas)" : "") . " ORDER BY nama_kas ASC, id_kas ASC") as $kas) {
            $html .= '<option value="' . (int)$kas['id_kas'] . '"' . ((int)$kas['id_kas'] === (int)$terpilih ? ' selected' : '') . '>' . Esc($kas['nama_kas']) . '</option>';
        }
        return $html;
    }

    // Menampilkan rekening dan jumlah kas; transaksi yang sedang diedit tidak ikut dihitung.
    // $dikembalikan adalah nominal pembayaran yang sedang diedit pada kas ini.
    function DetailKas($Conn, $kas, $kecualiTransaksi = 0, $dikembalikan = 0) {
        $rekening = trim((string)$kas['rekening_no']) === '' ? 'Tanpa rekening' : trim($kas['rekening_bank'] . ' ' . SensorNomor($kas['rekening_no']));
        return '<small class="text-muted">' . Esc($rekening) . ' - Jumlah kas' . ($kecualiTransaksi > 0 || $dikembalikan > 0 ? ' di luar data ini' : '') . ': <b>' . TampilJumlahKas(JumlahKas($Conn, (int)$kas['id_kas'], $kecualiTransaksi) + $dikembalikan) . '</b></small>';
    }

    // Menghentikan proses jika jumlah kas tidak cukup; dijalankan setelah KunciKas di dalam transaksi database
    function PeriksaKasCukup($Conn, $nama_kas, $tersedia, $dibutuhkan, $akhiran = '') {
        if ($tersedia < $dibutuhkan) {
            $Conn->rollback();
            PesanGagal('Jumlah kas ' . $nama_kas . ' tidak cukup. Tersedia ' . strip_tags(TampilJumlahKas($tersedia)) . ', dibutuhkan ' . TampilJumlahKas($dibutuhkan) . $akhiran . '.');
        }
    }

    // Meminta persetujuan jika sebuah perubahan membuat kas menjadi minus; $daftarMinus berisi [id_kas => jumlah].
    // Persetujuan berisi kas dan jumlahnya, sehingga diminta ulang jika angkanya berubah.
    function MintaPersetujuanMinus($Conn, $kas, $daftarMinus) {
        $minus = [];
        $html  = '';
        foreach ($daftarMinus as $id_kas => $jumlah) {
            $minus[] = $id_kas . ':' . $jumlah;
            $html   .= '<li>' . Esc($kas[$id_kas]['nama_kas']) . ': <b>' . strip_tags(TampilJumlahKas($jumlah)) . '</b></li>';
        }
        $persetujuan = implode(',', $minus);
        if ($persetujuan === '' || ($_POST['persetujuan'] ?? '') === $persetujuan) {
            return;
        }
        $Conn->rollback();
        echo '<div class="alert alert-warning mb-0" role="alert"><small>Data belum disimpan. Perubahan ini membuat kas berikut menjadi minus:<ul class="mb-2">' . $html . '</ul></small>'
            . '<div class="form-check"><input type="checkbox" class="form-check-input setuju-minus" id="SetujuMinus" value="' . Esc($persetujuan) . '">'
            . '<label class="form-check-label" for="SetujuMinus"><small>Saya mengerti dan tetap ingin menyimpan</small></label></div></div>';
        exit;
    }
?>
