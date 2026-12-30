<?php
    // Berkas pendukung: validasi input kas untuk proses tambah dan edit.
    // Pemanggil mengisi $id_kas (0 saat tambah) agar data sendiri tidak dianggap duplikat.
    if (!function_exists('AmbilTeks')) {
        http_response_code(404);
        exit;
    }
    $nama_kas = AmbilTeks('nama_kas', 'Nama kas', 255, 1, '<>');

    // Rekening boleh kosong untuk kas tunai; data yang tidak diisi disimpan sebagai NULL
    $AdaIsi        = fn($kunci) => is_string($_POST[$kunci] ?? null) && trim($_POST[$kunci]) !== '';
    $rekening_bank = $AdaIsi('rekening_bank') ? AmbilTeks('rekening_bank', 'Nama bank', 255, 1, '<>') : null;
    $rekening_no   = $AdaIsi('rekening_no') ? AmbilTeks('rekening_no', 'Nomor rekening', 50) : null;
    $rekening_an   = $AdaIsi('rekening_an') ? AmbilTeks('rekening_an', 'Atas nama rekening', 255, 1, '<>') : null;
    if (($rekening_bank ?? $rekening_no ?? $rekening_an) !== null && ($rekening_bank === null || $rekening_no === null)) {
        PesanGagal('Nama bank dan nomor rekening harus diisi bersamaan.');
    }
    if ($rekening_no !== null && !preg_match('/^[0-9][0-9\-. ]*$/', $rekening_no)) {
        PesanGagal('Nomor rekening hanya boleh berisi angka, spasi, titik, atau tanda hubung.');
    }
    if (SudahDipakai($Conn, 'kas', 'nama_kas', $nama_kas, 'id_kas', (string)$id_kas)) {
        PesanGagal('Nama kas tersebut sudah terdaftar.');
    }
?>
