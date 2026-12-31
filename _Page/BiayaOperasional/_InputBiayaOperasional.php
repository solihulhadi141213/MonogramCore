<?php
    // Berkas pendukung: validasi input biaya operasional untuk proses tambah dan edit.
    // Pemanggil mengisi $id_biaya_operasional (0 saat tambah) agar data sendiri tidak dianggap duplikat.
    if (!function_exists('AmbilTeks')) {
        http_response_code(404);
        exit;
    }
    $nama_biaya_operasional     = AmbilTeks('nama_biaya_operasional', 'Nama biaya operasional', 255);
    $kategori_biaya_operasional = AmbilTeks('kategori_biaya_operasional', 'Kategori', 255);

    // Deskripsi boleh kosong dan disimpan sebagai NULL; baris baru disamakan agar panjangnya sesuai input
    $_POST['deskripsi_biaya_operasional'] = is_string($_POST['deskripsi_biaya_operasional'] ?? null) ? str_replace("\r\n", "\n", trim($_POST['deskripsi_biaya_operasional'])) : '';
    $deskripsi_biaya_operasional = $_POST['deskripsi_biaya_operasional'] === '' ? null : AmbilTeks('deskripsi_biaya_operasional', 'Deskripsi', 1000, 1, '<>');
    if (SudahDipakai($Conn, 'biaya_operasional', 'nama_biaya_operasional', $nama_biaya_operasional, 'id_biaya_operasional', (string)$id_biaya_operasional)) {
        PesanGagal('Biaya operasional tersebut sudah terdaftar.');
    }
?>
