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
?>
