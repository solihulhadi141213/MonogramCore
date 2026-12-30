<?php
    // Berkas pendukung: validasi input fitur untuk proses tambah dan edit.
    // Pemanggil mengisi $id_akses_fitur (0 saat tambah) agar data sendiri tidak dianggap duplikat.
    if (!function_exists('AmbilTeks')) {
        http_response_code(404);
        exit;
    }
    $nama       = AmbilTeks('nama', 'Nama fitur', 100);
    $kategori   = AmbilTeks('kategori', 'Kategori', 50);
    $kode       = AmbilTeks('kode', 'Kode', 32, 6);
    $keterangan = AmbilTeks('keterangan', 'Keterangan', 500, 1, '<>');
    if (SudahDipakai($Conn, 'akses_fitur', 'kode', $kode, 'id_akses_fitur', (string)$id_akses_fitur)) {
        PesanGagal('Kode tersebut sudah terdaftar.');
    }
    if (SudahDipakai($Conn, 'akses_fitur', 'nama', $nama, 'id_akses_fitur', (string)$id_akses_fitur)) {
        PesanGagal('Nama fitur tersebut sudah terdaftar.');
    }
?>
