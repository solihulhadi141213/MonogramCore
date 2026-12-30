<?php
    // Berkas pendukung: aturan data supplier yang dipakai bersama oleh form, tabel, dan import.
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Kolom tabel supplier beserta label dan batas panjangnya; urutannya sama dengan kolom template import
    const KOLOM_SUPPLIER = [
        'nama_supplier'   => ['Nama Supplier', 255],
        'kontak_supplier' => ['Kontak', 20],
        'email_supplier'  => ['Email', 255],
        'alamat_supplier' => ['Alamat', 1000],
        'rekening_bank'   => ['Nama Bank', 255],
        'rekening_nomor'  => ['Nomor Rekening', 50],
        'rekening_an'     => ['Atas Nama Rekening', 255]
    ];

    // Memeriksa data supplier; mengembalikan [data siap simpan, daftar kesalahan]
    function PeriksaSupplier($input) {
        $data  = [];
        $error = [];
        foreach (KOLOM_SUPPLIER as $kolom => [$label, $maksimal]) {
            $nilai = is_string($input[$kolom] ?? null) ? trim($input[$kolom]) : '';
            if (!mb_check_encoding($nilai, 'UTF-8') || mb_strlen($nilai, 'UTF-8') > $maksimal) {
                $error[] = $label . ' maksimal ' . $maksimal . ' karakter';
            } elseif (strpbrk($nilai, '<>') !== false) {
                $error[] = $label . ' tidak boleh memuat karakter < >';
            }
            // Data yang tidak diisi disimpan sebagai NULL
            $data[$kolom] = $nilai === '' ? null : $nilai;
        }
        if ($data['nama_supplier'] === null) {
            $error[] = 'Nama Supplier tidak boleh kosong';
        }
        if ($data['kontak_supplier'] !== null && !preg_match('/^\+?[0-9][0-9\- ]{5,18}$/', $data['kontak_supplier'])) {
            $error[] = 'Kontak harus terdiri dari 6 sampai 19 angka, boleh memakai spasi, tanda hubung, atau diawali tanda tambah';
        }
        if ($data['email_supplier'] !== null && !filter_var($data['email_supplier'], FILTER_VALIDATE_EMAIL)) {
            $error[] = 'Format Email tidak valid';
        }
        if ($data['rekening_nomor'] !== null && !preg_match('/^[0-9][0-9\-. ]*$/', $data['rekening_nomor'])) {
            $error[] = 'Nomor Rekening hanya boleh berisi angka, spasi, titik, atau tanda hubung';
        }
        // Informasi rekening hanya berguna jika bank dan nomornya lengkap
        if (($data['rekening_bank'] ?? $data['rekening_nomor'] ?? $data['rekening_an']) !== null && ($data['rekening_bank'] === null || $data['rekening_nomor'] === null)) {
            $error[] = 'Nama Bank dan Nomor Rekening harus diisi bersamaan';
        }
        return [$data, $error];
    }

    // Memeriksa supplier lain dengan nama, kontak, dan email yang sama persis
    function SupplierSudahAda($Conn, $data, $idDikecualikan = 0) {
        $stmt = $Conn->prepare("SELECT 1 FROM supplier WHERE nama_supplier = ? AND COALESCE(kontak_supplier, '') = COALESCE(?, '') AND COALESCE(email_supplier, '') = COALESCE(?, '') AND id_supplier <> ? LIMIT 1");
        $stmt->bind_param("sssi", $data['nama_supplier'], $data['kontak_supplier'], $data['email_supplier'], $idDikecualikan);
        $stmt->execute();
        $ada = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $ada;
    }

    // Menyimpan satu supplier baru
    function SimpanSupplier($Conn, $data) {
        $stmt = $Conn->prepare("INSERT INTO supplier (" . implode(', ', array_keys(KOLOM_SUPPLIER)) . ") VALUES (?, ?, ?, ?, ?, ?, ?)");
        $nilai = array_values($data);
        $stmt->bind_param("sssssss", ...$nilai);
        $stmt->execute();
        $stmt->close();
    }

    // Menyensor tiga digit terakhir kontak, contoh: 1234***
    function SensorKontak($kontak) {
        $kontak = trim((string)$kontak);
        return $kontak === '' ? '-' : mb_substr($kontak, 0, -3, 'UTF-8') . '***';
    }

    // Menampilkan nilai yang sudah diamankan, atau tanda hubung jika kosong
    function NilaiSupplier($nilai) {
        return trim((string)$nilai) === '' ? '-' : nl2br(Esc($nilai));
    }
?>
