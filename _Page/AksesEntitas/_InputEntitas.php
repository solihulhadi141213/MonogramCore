<?php
    // Berkas pendukung: validasi input level akses untuk proses tambah dan edit.
    // Pemanggil mengisi $uuid_akses_entitas agar data sendiri tidak dianggap duplikat.
    if (!function_exists('AmbilTeks')) {
        http_response_code(404);
        exit;
    }
    $akses      = AmbilTeks('akses', 'Nama level', 50);
    $keterangan = AmbilTeks('keterangan', 'Keterangan', 500, 1, '<>');
    if (SudahDipakai($Conn, 'akses_entitas', 'akses', $akses, 'uuid_akses_entitas', $uuid_akses_entitas)) {
        PesanGagal('Nama level tersebut sudah terdaftar.');
    }

    // Tanpa izin khusus, fitur bawaan tidak ikut diubah (null)
    $DaftarFitur = IjinAksesSaya($Conn, $SessionIdAkses, 'Default Fitur Entitas Akses') === 'Ada' ? AmbilFiturDipilih($Conn) : null;
?>
