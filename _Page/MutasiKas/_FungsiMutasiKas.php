<?php
    // Berkas pendukung: fungsi khusus fitur Mutasi Kas, termasuk saldo awal kas.
    // Dimuat setelah ../Akses/_ValidasiRequest.php karena memakai Esc() dan PesanGagal().
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include_once __DIR__ . "/../Barang/_FungsiBarang.php";
    include_once __DIR__ . "/../Kas/_FungsiKas.php";

    // Keterangan pada transaksi_kas yang membedakan biaya transfer dari nominal mutasi
    const KETERANGAN_BIAYA = 'Biaya Transfer';

    // Satu baris per mutasi atau saldo awal, lengkap dengan kas asal, kas tujuan, biaya, dan metode
    const SUMBER_MUTASI = "(SELECT tr.*, asal.id_kas AS id_kas_asal, kas_asal.nama_kas AS nama_kas_asal,
        tujuan.id_kas AS id_kas_tujuan, kas_tujuan.nama_kas AS nama_kas_tujuan,
        COALESCE(biaya.nominal, 0) AS biaya, bayar.metode, bayar.nominal AS nominal_bayar
        FROM transaksi tr
        LEFT JOIN transaksi_kas asal ON asal.id_transaksi = tr.id_transaksi AND asal.arah_kas = 'Keluar' AND asal.keterangan IS NULL
        LEFT JOIN kas kas_asal ON kas_asal.id_kas = asal.id_kas
        LEFT JOIN transaksi_kas tujuan ON tujuan.id_transaksi = tr.id_transaksi AND tujuan.arah_kas = 'Masuk'
        LEFT JOIN kas kas_tujuan ON kas_tujuan.id_kas = tujuan.id_kas
        LEFT JOIN transaksi_kas biaya ON biaya.id_transaksi = tr.id_transaksi AND biaya.keterangan = '" . KETERANGAN_BIAYA . "'
        LEFT JOIN transaksi_pembayaran bayar ON bayar.id_transaksi = tr.id_transaksi
        WHERE tr.kategori_transaksi IN ('Mutasi Kas', 'Saldo Awal'))";

    // Mengambil satu mutasi dari ID yang dikirim form, proses berhenti jika tidak ditemukan
    function AmbilMutasiWajib($Conn) {
        $id   = is_string($_POST['id_transaksi'] ?? null) ? (int)$_POST['id_transaksi'] : 0;
        $stmt = $Conn->prepare("SELECT t.* FROM " . SUMBER_MUTASI . " t WHERE t.id_transaksi = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (empty($data)) {
            PesanGagal('Mutasi kas tidak ditemukan.');
        }
        return $data;
    }

    // Mengambil pilihan metode dari kolom enum agar selalu sesuai dengan database
    function DaftarMetode($Conn) {
        $kolom = $Conn->query("SHOW COLUMNS FROM transaksi_pembayaran LIKE 'metode'")->fetch_assoc();
        preg_match_all("/'([^']+)'/", $kolom['Type'], $hasil);
        return $hasil[1];
    }

    // Menampilkan metode pembayaran sebagai badge
    function LabelMetode($metode) {
        $warna = ['Manual' => 'bg-secondary', 'Transfer' => 'bg-primary', 'Online' => 'bg-info text-dark', 'QRIS' => 'bg-success'];
        return empty($metode) ? '-' : '<span class="badge ' . ($warna[$metode] ?? 'bg-secondary') . '">' . Esc($metode) . '</span>';
    }

    // Menyusun pilihan kas; $tanpaCatatan = true hanya menampilkan kas yang belum memiliki catatan
    function OpsiKas($Conn, $terpilih = 0, $tanpaCatatan = false) {
        $html = '<option value=""></option>';
        foreach ($Conn->query("SELECT id_kas, nama_kas FROM kas k" . ($tanpaCatatan ? " WHERE NOT EXISTS (SELECT 1 FROM transaksi_kas tk WHERE tk.id_kas = k.id_kas)" : "") . " ORDER BY nama_kas ASC, id_kas ASC") as $kas) {
            $html .= '<option value="' . (int)$kas['id_kas'] . '"' . ((int)$kas['id_kas'] === (int)$terpilih ? ' selected' : '') . '>' . Esc($kas['nama_kas']) . '</option>';
        }
        return $html;
    }

    // Membuat kode mutasi yang belum dipakai, contoh: MUT-20270101-A7K2M; karakter yang mirip tidak dipakai
    function BuatKodeMutasi($Conn) {
        $karakter = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
        do {
            $kode = 'MUT-' . WaktuLokal('Ymd') . '-';
            for ($i = 0; $i < 5; $i++) {
                $kode .= $karakter[random_int(0, strlen($karakter) - 1)];
            }
        } while (SudahDipakai($Conn, 'transaksi', 'kode_transaksi', $kode, 'id_transaksi'));
        return $kode;
    }

    // Membaca dan memeriksa input form mutasi; jumlah kas diperiksa terpisah setelah data kas dikunci
    function AmbilInputMutasi($Conn, $saldoAwal) {
        $id     = fn($kunci) => is_string($_POST[$kunci] ?? null) ? (int)$_POST[$kunci] : 0;
        $teks   = $_POST['datetime_transaksi'] ?? null;
        $waktu  = is_string($teks) && preg_match('/^20\d{2}-\d{2}-\d{2}T([01]\d|2[0-3]):[0-5]\d$/D', $teks) ? LokalKeUtc(str_replace('T', ' ', $teks) . ':00') : '';
        if ($waktu === '') {
            PesanGagal('Tanggal dan jam tidak valid.');
        }
        if ($waktu > WaktuUtc()) {
            PesanGagal('Tanggal dan jam tidak boleh melebihi waktu sekarang.');
        }
        $input = ['waktu' => $waktu, 'asal' => 0, 'tujuan' => $id('id_kas_tujuan'), 'biaya' => 0, 'metode' => null];
        if (!$saldoAwal) {
            $input['asal'] = $id('id_kas_asal');
            if ($input['asal'] <= 0) {
                PesanGagal('Kas asal belum dipilih.');
            }
        }
        if ($input['tujuan'] <= 0) {
            PesanGagal('Kas tujuan belum dipilih.');
        }
        if ($input['asal'] === $input['tujuan']) {
            PesanGagal('Kas asal dan kas tujuan tidak boleh sama.');
        }
        $nominal = BacaRupiah($_POST['nominal'] ?? null);
        if ($nominal === null || $nominal < 1) {
            PesanGagal('Nominal harus berupa angka bulat lebih dari 0 dan maksimal 13 digit.');
        }
        $input['nominal'] = (int)$nominal;
        if (!$saldoAwal) {
            $input['metode'] = $_POST['metode'] ?? '';
            if (!in_array($input['metode'], DaftarMetode($Conn), true)) {
                PesanGagal('Metode pembayaran belum dipilih.');
            }
            // Biaya transfer boleh kosong
            $biaya = trim(is_string($_POST['biaya'] ?? null) ? $_POST['biaya'] : '') === '' ? 0 : BacaRupiah($_POST['biaya']);
            if ($biaya === null) {
                PesanGagal('Biaya transfer harus berupa angka bulat dan maksimal 13 digit.');
            }
            $input['biaya'] = (int)$biaya;
        }
        return $input;
    }

    // Menghentikan proses jika kas asal tidak cukup untuk nominal dan biaya transfer; dijalankan setelah KunciKas
    function PeriksaKasAsal($Conn, $kas, $input, $kecualiTransaksi = 0) {
        $tersedia = JumlahKas($Conn, $input['asal'], $kecualiTransaksi);
        $total    = $input['nominal'] + $input['biaya'];
        if ($tersedia < $total) {
            $Conn->rollback();
            PesanGagal('Jumlah kas ' . $kas['nama_kas'] . ' tidak cukup. Tersedia ' . strip_tags(TampilJumlahKas($tersedia)) . ', dibutuhkan ' . TampilJumlahKas($total) . ($input['biaya'] > 0 ? ' termasuk biaya transfer.' : '.'));
        }
    }

    // Mencatat uang keluar dan masuk pada transaksi_kas; dijalankan di dalam transaksi database oleh pemanggil
    function CatatKasMutasi($Conn, $id_transaksi, $input) {
        $catatan = [];
        if ($input['asal'] > 0) {
            $catatan[] = [$input['asal'], 'Keluar', $input['nominal'], null];
        }
        $catatan[] = [$input['tujuan'], 'Masuk', $input['nominal'], $input['asal'] > 0 ? null : 'Saldo Awal'];
        if ($input['biaya'] > 0) {
            $catatan[] = [$input['asal'], 'Keluar', $input['biaya'], KETERANGAN_BIAYA];
        }
        $stmt = $Conn->prepare("INSERT INTO transaksi_kas (id_transaksi, id_kas, arah_kas, nominal, keterangan) VALUES (?, ?, ?, ?, ?)");
        foreach ($catatan as [$id_kas, $arah, $nominal, $keterangan]) {
            $stmt->bind_param("iisis", $id_transaksi, $id_kas, $arah, $nominal, $keterangan);
            $stmt->execute();
        }
        $stmt->close();
    }
?>
