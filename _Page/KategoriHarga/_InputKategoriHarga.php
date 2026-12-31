<?php
    // Berkas pendukung: validasi input kategori harga untuk proses tambah dan edit.
    // Pemanggil mengisi $id_barang_kategori_harga (0 saat tambah) agar data sendiri tidak dianggap duplikat.
    if (!function_exists('AmbilTeks')) {
        http_response_code(404);
        exit;
    }
    $kategori_harga = AmbilTeks('kategori_harga', 'Nama kategori harga', 50);

    // Keterangan boleh kosong dan disimpan sebagai NULL; baris baru disamakan agar panjangnya sesuai input
    $_POST['keterangan'] = is_string($_POST['keterangan'] ?? null) ? str_replace("\r\n", "\n", trim($_POST['keterangan'])) : '';
    $keterangan = $_POST['keterangan'] === '' ? null : AmbilTeks('keterangan', 'Keterangan', 255, 1, '<>');
    if (SudahDipakai($Conn, 'barang_kategori_harga', 'kategori_harga', $kategori_harga, 'id_barang_kategori_harga', (string)$id_barang_kategori_harga)) {
        PesanGagal('Kategori harga tersebut sudah terdaftar.');
    }
?>