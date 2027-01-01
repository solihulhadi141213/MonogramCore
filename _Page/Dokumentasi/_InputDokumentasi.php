<?php
    // Berkas pendukung: membaca dan memvalidasi data utama dokumentasi dari form tambah dan edit.
    if (!function_exists('BacaDokumentasi')) {
        http_response_code(404);
        exit;
    }

    // Bagian yang dapat diubah sendiri melalui klik dua kali pada halaman kelola konten
    const BAGIAN_DOKUMENTASI = ['Judul', 'Kategori', 'Author', 'Tanggal', 'Deskripsi'];

    // Menentukan bagian yang diproses; kosong berarti seluruh data utama
    function BagianDipilih($nilai) {
        if ($nilai === null || $nilai === '') {
            return BAGIAN_DOKUMENTASI;
        }
        if (!in_array($nilai, BAGIAN_DOKUMENTASI, true)) {
            PesanGagal('Bagian dokumentasi tidak dikenal.');
        }
        return [$nilai];
    }

    // Mengambil nilai setiap bagian dengan nama parameter sesuai struktur JSON
    function AmbilInputDokumentasi($bagian) {
        $hasil = [];
        if (in_array('Judul', $bagian, true)) {
            $hasil['Judul'] = AmbilTeks('Judul', 'Judul', 150, 1, '<>');
        }
        if (in_array('Kategori', $bagian, true)) {
            $hasil['Kategori'] = AmbilTeks('Kategori', 'Kategori', 100, 1, '<>');
        }
        if (in_array('Deskripsi', $bagian, true)) {
            $hasil['Deskripsi'] = AmbilTeks('Deskripsi', 'Deskripsi', 1000, 1, '<>');
        }
        if (in_array('Author', $bagian, true)) {
            $hasil['CreatBy'] = AmbilTeks('CreatBy', 'Author', 100, 1, '<>');
        }
        if (in_array('Tanggal', $bagian, true)) {
            // Tanggal dan jam diisi menurut waktu lokal pengguna lalu disimpan sebagai UTC
            $tanggal = is_string($_POST['tanggal'] ?? null) ? $_POST['tanggal'] : '';
            $jam     = is_string($_POST['jam'] ?? null) ? $_POST['jam'] : '';
            $waktu   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jam) ? LokalKeUtc($tanggal . ' ' . $jam . ':00') : '';
            if ($waktu === '') {
                PesanGagal('Tanggal atau jam tidak valid.');
            }
            $hasil['CreateAt'] = $waktu . ' UTC';
        }
        return $hasil;
    }

    // Menolak judul yang sudah dipakai dokumentasi lain tanpa membedakan huruf besar dan kecil
    function PeriksaJudul($daftar, $judul, $idDikecualikan = '') {
        foreach ($daftar as $data) {
            if ($data['id'] !== $idDikecualikan && mb_strtolower($data['Judul'], 'UTF-8') === mb_strtolower($judul, 'UTF-8')) {
                PesanGagal('Judul tersebut sudah digunakan.');
            }
        }
    }
?>
