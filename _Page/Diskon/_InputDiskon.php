<?php
    // Berkas pendukung: validasi input diskon untuk proses tambah dan edit.
    if (!defined('SASARAN_DISKON')) {
        http_response_code(404);
        exit;
    }
    $id_barang = (int)AmbilDataWajib($Conn, 'barang', 'id_barang', 'Barang')['id_barang'];
    $persen    = BacaPersenDiskon($_POST['diskon'] ?? null);
    if ($persen === null) {
        PesanGagal('Diskon harus berupa bilangan bulat 1 sampai 100.');
    }
    $member = $_POST['hanya_untuk_member'] ?? '';
    if ($member !== '0' && $member !== '1') {
        PesanGagal('Sasaran diskon tidak valid.');
    }
    $member = (int)$member;

    // Waktu diisi dalam zona waktu pengguna dan disimpan dalam UTC
    $datetime_start = BacaWaktuDiskon($_POST['datetime_start'] ?? null);
    $datetime_end   = BacaWaktuDiskon($_POST['datetime_end'] ?? null);
    if ($datetime_start === null || $datetime_end === null) {
        PesanGagal('Waktu mulai dan berakhir wajib diisi dengan benar.');
    }
    if ($datetime_end <= $datetime_start) {
        PesanGagal('Waktu berakhir harus setelah waktu mulai.');
    }
?>
