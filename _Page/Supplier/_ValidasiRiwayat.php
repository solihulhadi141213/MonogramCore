<?php
    // Berkas pendukung: memeriksa sesi dan izin, lalu menormalkan parameter query riwayat transaksi supplier.
    // Pemanggil dapat mengisi $KolomTabel jika respons berupa baris tabel.
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    $KodeIzin = 'Detail Supplier';
    include __DIR__ . "/../Akses/_ValidasiRequest.php";

    // Hanya terima teks, lalu batasi setiap parameter pada bentuk yang aman untuk query
    $_POST = array_filter($_POST, 'is_string');
    $_POST['id_supplier'] = (string)(int)($_POST['id_supplier'] ?? 0);
    $_POST['page']        = (string)max(1, (int)($_POST['page'] ?? 1));
    $_POST['batas']       = (string)min(500, max(1, (int)($_POST['batas'] ?? 10)));
    $_POST['ShortBy']     = ($_POST['ShortBy'] ?? '') === 'ASC' ? 'ASC' : 'DESC';
    foreach (['keyword_by', 'OrderBy'] as $kunci) {
        if (!in_array($_POST[$kunci] ?? '', ['tanggal', 'kategori', 'status', 'nama_barang'], true)) {
            unset($_POST[$kunci]);
        }
    }
    foreach (['periode_awal', 'periode_akhir', 'periode_transaksi_1', 'periode_transaksi_2'] as $kunci) {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST[$kunci] ?? '')) {
            unset($_POST[$kunci]);
        }
    }

    // Nama file export memuat nama supplier, misalnya Riwayat-Transaksi-Supplier-Batik-ABC.xlsx
    function NamaFileSupplier($judul) {
        return trim(preg_replace('/[^A-Za-z0-9]+/', '-', $judul), '-') . '.xlsx';
    }

    // Menyusun syarat pencarian riwayat: [syarat, tipe parameter, parameter]. $peta berisi [pilihan => kolom] dan
    // $semua berisi kolom yang dicari jika pengguna tidak memilih kolom; keduanya hanya berasal dari kode program.
    function SyaratRiwayat($peta, $semua) {
        $syarat    = "t.id_supplier = ?";
        $tipe      = "i";
        $parameter = [(int)$_POST['id_supplier']];
        $pilihan   = isset($peta[$_POST['keyword_by'] ?? '']) ? $_POST['keyword_by'] : '';
        $keyword   = trim($_POST['keyword'] ?? '');
        if ($keyword === '') {
            return [$syarat, $tipe, $parameter];
        }

        // Tanggal lokal pengguna diubah menjadi rentang UTC; kategori dan status dicocokkan utuh karena berasal dari pilihan
        if ($pilihan === 'tanggal') {
            [$awal, $akhir] = (strlen($keyword) === 10 ? RentangUtc($keyword) : null) ?? ['9999-12-31 00:00:00', '9999-12-31 00:00:00'];
            return [$syarat . " AND t.datetime_transaksi >= ? AND t.datetime_transaksi < ?", $tipe . "ss", array_merge($parameter, [$awal, $akhir])];
        }
        if (in_array($pilihan, ['kategori', 'status'], true)) {
            return [$syarat . " AND {$peta[$pilihan]} = ?", $tipe . "s", array_merge($parameter, [$keyword])];
        }
        $kolomCari = $pilihan === '' ? $semua : [$peta[$pilihan]];
        $cari      = '%' . addcslashes($keyword, '%_\\') . '%';
        return [
            $syarat . " AND (" . implode(' OR ', array_map(fn($kolom) => "{$kolom} LIKE ?", $kolomCari)) . ")",
            $tipe . str_repeat("s", count($kolomCari)),
            array_merge($parameter, array_fill(0, count($kolomCari), $cari))
        ];
    }
?>
