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

    // Kolom yang boleh dipakai untuk mengurutkan selain kode mutasi
    const URUTAN_MUTASI = ['datetime_transaksi', 'nama_kas_asal', 'nama_kas_tujuan', 'jumlah', 'biaya', 'metode'];

    // Menyusun syarat dari filter kas, metode, dan tanggal; dipakai tabel dan export.
    // Tanggal lokal pengguna diubah menjadi rentang UTC dan hanya dipakai jika formatnya benar.
    function SyaratMutasi($Conn) {
        $syarat = [];
        $id_kas = is_string($_POST['id_kas'] ?? null) ? (int)$_POST['id_kas'] : 0;
        if ($id_kas > 0) {
            $syarat[] = "(t.id_kas_asal = {$id_kas} OR t.id_kas_tujuan = {$id_kas})";
        }
        if (in_array($_POST['metode'] ?? '', DaftarMetode($Conn), true)) {
            $syarat[] = "t.metode = '" . $Conn->real_escape_string($_POST['metode']) . "'";
        }
        foreach (['dari' => ['>=', 0], 'sampai' => ['<', 1]] as $nama => [$operator, $batas]) {
            $rentang = is_string($_POST[$nama] ?? null) && strlen($_POST[$nama]) === 10 ? RentangUtc($_POST[$nama]) : null;
            if ($rentang !== null) {
                $syarat[] = "t.datetime_transaksi {$operator} '{$rentang[$batas]}'";
            }
        }
        return implode(' AND ', $syarat);
    }

    // Menyusun lanjutan query export: seluruh syarat, kode yang dicari, dan urutan, tanpa batas halaman
    function QueryExportMutasi($Conn) {
        $syarat = array_filter([SyaratMutasi($Conn)]);
        $kode   = is_string($_POST['keyword'] ?? null) ? trim($_POST['keyword']) : '';
        if ($kode !== '') {
            $syarat[] = "t.kode_transaksi LIKE '%" . $Conn->real_escape_string(addcslashes($kode, '%_\\')) . "%'";
        }
        $urutan = in_array($_POST['OrderBy'] ?? '', array_merge(['kode_transaksi'], URUTAN_MUTASI), true) ? $_POST['OrderBy'] : 'id_transaksi';
        $arah   = ($_POST['ShortBy'] ?? '') === 'ASC' ? 'ASC' : 'DESC';
        return 'FROM ' . SUMBER_MUTASI . ' t ' . ($syarat ? 'WHERE ' . implode(' AND ', $syarat) : '') . " ORDER BY t.{$urutan} {$arah}, t.id_transaksi DESC";
    }

    // Mengambil seluruh uang keluar dan masuk milik satu mutasi, termasuk biaya transfer
    function AmbilCatatanKas($Conn, $id_transaksi) {
        $stmt = $Conn->prepare("SELECT k.nama_kas, tk.arah_kas, tk.nominal, tk.keterangan FROM transaksi_kas tk JOIN kas k ON k.id_kas = tk.id_kas WHERE tk.id_transaksi = ? ORDER BY tk.id_transaksi_kas ASC");
        $stmt->bind_param("i", $id_transaksi);
        $stmt->execute();
        $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $daftar;
    }

    // Mengambil satu mutasi atau saldo awal; null jika tidak ditemukan
    function AmbilMutasi($Conn, $id) {
        $stmt = $Conn->prepare("SELECT t.* FROM " . SUMBER_MUTASI . " t WHERE t.id_transaksi = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $data;
    }

    // Mengambil mutasi dari ID yang dikirim form, proses berhenti jika tidak ditemukan
    function AmbilMutasiWajib($Conn) {
        $data = AmbilMutasi($Conn, is_string($_POST['id_transaksi'] ?? null) ? (int)$_POST['id_transaksi'] : 0);
        if (empty($data)) {
            PesanGagal('Mutasi kas tidak ditemukan.');
        }
        return $data;
    }

    // Saldo awal hanya boleh diubah atau dihapus oleh pengguna yang memiliki izin Saldo Awal Kas
    function WajibIjinSaldoAwal($Conn, $SessionIdAkses, $data) {
        if ($data['kategori_transaksi'] === 'Saldo Awal' && IjinAksesSaya($Conn, $SessionIdAkses, 'Saldo Awal Kas') !== 'Ada') {
            http_response_code(403);
            PesanGagal('Maaf, anda tidak memiliki izin mengubah saldo awal kas.');
        }
    }

    // Penanda isi mutasi saat form dibuka, dipakai untuk mengetahui perubahan oleh pengguna lain
    function VersiMutasi($data) {
        return empty($data) ? '' : md5(json_encode([$data['datetime_transaksi'], $data['jumlah'], $data['id_kas_asal'], $data['id_kas_tujuan'], $data['biaya'], $data['metode'], $data['UpdateAt']]));
    }

    // Mengunci kas lama dan kas baru, lalu memastikan mutasi masih sama dengan saat form dibuka.
    // Harus dipanggil tepat setelah begin_transaction; mengembalikan data kas yang dikunci.
    function KunciMutasi($Conn, $data, $kasBaru = []) {
        $kas   = KunciKas($Conn, array_filter(array_merge([$data['id_kas_asal'], $data['id_kas_tujuan']], $kasBaru)));
        $versi = is_string($_POST['versi'] ?? null) ? $_POST['versi'] : '';
        if (VersiMutasi($data) !== $versi || VersiMutasi(AmbilMutasi($Conn, (int)$data['id_transaksi'])) !== $versi) {
            $Conn->rollback();
            PesanGagal('Data ini baru saja diubah atau dihapus pengguna lain. Tutup form lalu buka kembali.');
        }
        return $kas;
    }

    // Menghitung jumlah satu kas jika mutasi diganti dengan $input; $input = null berarti mutasi dihapus
    function JumlahKasSesudah($Conn, $id_kas, $id_transaksi, $input = null) {
        $jumlah = JumlahKas($Conn, $id_kas, $id_transaksi);
        if ($input !== null) {
            $jumlah += $id_kas === $input['tujuan'] ? $input['nominal'] : 0;
            $jumlah -= $id_kas === $input['asal'] ? $input['nominal'] + $input['biaya'] : 0;
        }
        return $jumlah;
    }

    // Meminta persetujuan jika perubahan membuat kas selain kas asal menjadi minus.
    // Persetujuan berisi kas dan jumlahnya, sehingga diminta ulang jika angkanya berubah.
    function PeriksaKasMinus($Conn, $kas, $id_transaksi, $input) {
        $minus = [];
        foreach ($kas as $id_kas => $data) {
            $jumlah = JumlahKasSesudah($Conn, $id_kas, $id_transaksi, $input);
            if ($id_kas !== $input['asal'] && $jumlah < 0) {
                $minus[$id_kas] = $id_kas . ':' . $jumlah;
                $daftar[]       = '<li>' . Esc($data['nama_kas']) . ': <b>' . strip_tags(TampilJumlahKas($jumlah)) . '</b></li>';
            }
        }
        $persetujuan = implode(',', $minus);
        if ($persetujuan === '' || ($_POST['persetujuan'] ?? '') === $persetujuan) {
            return;
        }
        $Conn->rollback();
        echo '<div class="alert alert-warning mb-0" role="alert"><small>Data belum disimpan. Perubahan ini membuat kas berikut menjadi minus:<ul class="mb-2">' . implode('', $daftar) . '</ul></small>'
            . '<div class="form-check"><input type="checkbox" class="form-check-input setuju-minus" id="SetujuMinus" value="' . Esc($persetujuan) . '">'
            . '<label class="form-check-label" for="SetujuMinus"><small>Saya mengerti dan tetap ingin menyimpan</small></label></div></div>';
        exit;
    }

    // Menampilkan rekening dan jumlah kas; pada form edit, mutasi yang sedang diedit tidak ikut dihitung
    function DetailKas($Conn, $kas, $kecualiTransaksi = 0) {
        $rekening = trim((string)$kas['rekening_no']) === '' ? 'Tanpa rekening' : trim($kas['rekening_bank'] . ' ' . SensorNomor($kas['rekening_no']));
        return '<small class="text-muted">' . Esc($rekening) . ' - Jumlah kas' . ($kecualiTransaksi > 0 ? ' di luar data ini' : '') . ': <b>' . TampilJumlahKas(JumlahKas($Conn, (int)$kas['id_kas'], $kecualiTransaksi)) . '</b></small>';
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

    // Menyusun pilihan kas; $tanpaCatatan = true hanya menampilkan kas terpilih dan kas yang belum memiliki catatan
    function OpsiKas($Conn, $terpilih = 0, $tanpaCatatan = false) {
        $html = '<option value=""></option>';
        foreach ($Conn->query("SELECT id_kas, nama_kas FROM kas k" . ($tanpaCatatan ? " WHERE k.id_kas = " . (int)$terpilih . " OR NOT EXISTS (SELECT 1 FROM transaksi_kas tk WHERE tk.id_kas = k.id_kas)" : "") . " ORDER BY nama_kas ASC, id_kas ASC") as $kas) {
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
