<?php
    // Berkas pendukung: validasi input barang untuk proses tambah dan edit.
    // Pemanggil mengisi $DataBarang (null saat tambah) dan $UbahHargaPokok (false jika harga pokok tidak boleh diubah).
    if (!function_exists('BacaRupiah')) {
        http_response_code(404);
        exit;
    }
    $kode_barang = AmbilTeks('kode_barang', 'Kode barang', 50);
    if (!preg_match('/^[A-Za-z0-9._\/-]+$/D', $kode_barang)) {
        PesanGagal('Kode barang hanya boleh berisi huruf, angka, titik, garis miring, garis bawah, atau tanda hubung.');
    }
    if (SudahDipakai($Conn, 'barang', 'kode_barang', $kode_barang, 'id_barang', (string)($DataBarang['id_barang'] ?? 0))) {
        PesanGagal('Kode barang tersebut sudah terdaftar.');
    }
    $nama_barang     = AmbilTeks('nama_barang', 'Nama barang', 255, 1, '<>');
    $kategori_barang = AmbilTeks('kategori_barang', 'Kategori', 100, 1, '<>');
    $satuan_barang   = AmbilTeks('satuan_barang', 'Satuan', 30);

    // Deskripsi boleh kosong; baris baru disamakan agar panjangnya sesuai input
    $_POST['deskripsi_barang'] = is_string($_POST['deskripsi_barang'] ?? null) ? str_replace("\r\n", "\n", trim($_POST['deskripsi_barang'])) : '';
    $deskripsi_barang = $_POST['deskripsi_barang'] === '' ? null : AmbilTeks('deskripsi_barang', 'Deskripsi', 2000, 1, '<>');

    // Stok hanya diterima saat tambah barang
    $stok_barang  = empty($DataBarang) ? BacaDesimal($_POST['stok_barang'] ?? null) : (float)$DataBarang['stok_barang'];
    $stok_minimum = BacaDesimal($_POST['stok_minimum'] ?? null);
    if ($stok_barang === null || $stok_minimum === null) {
        PesanGagal('Stok dan stok minimum harus berupa angka nol atau lebih, maksimal dua angka desimal.');
    }

    // Harga pokok; nilai lama dipertahankan jika tidak diubah agar pecahan rupiah hasil perhitungan tidak hilang
    $harga_beli = $DataBarang['harga_beli'] ?? null;
    if ($UbahHargaPokok) {
        $hargaBaru = BacaRupiah($_POST['harga_beli'] ?? null);
        if ($hargaBaru === null) {
            PesanGagal('Harga pokok wajib diisi dengan angka, contoh: 25.000');
        }
        if ($harga_beli === null || RupiahUntukInput($hargaBaru) !== RupiahUntukInput($harga_beli)) {
            $harga_beli = $hargaBaru;
        }
    }

    // Harga jual per kategori; kategori yang dikosongkan tidak memiliki harga
    $InputHarga  = is_array($_POST['harga'] ?? null) ? $_POST['harga'] : [];
    $DaftarHarga = [];
    foreach (HargaPerKategori($Conn) as $kategori) {
        $isi = $InputHarga[$kategori['id_barang_kategori_harga']] ?? '';
        if ($isi === '') {
            continue;
        }
        $harga = BacaRupiah($isi);
        if ($harga === null) {
            PesanGagal('Harga jual ' . $kategori['kategori_harga'] . ' harus berupa angka, contoh: 25.000');
        }
        $DaftarHarga[(int)$kategori['id_barang_kategori_harga']] = $harga;
    }

    // Satuan multi; nama tidak boleh kembar atau sama dengan satuan utama
    $InputSatuan   = is_array($_POST['satuan_multi'] ?? null) ? $_POST['satuan_multi'] : [];
    $InputKonversi = is_array($_POST['konversi_multi'] ?? null) ? $_POST['konversi_multi'] : [];
    if (count($InputSatuan) > MAKSIMAL_SATUAN_MULTI) {
        PesanGagal('Satuan multi maksimal ' . MAKSIMAL_SATUAN_MULTI . ' baris.');
    }
    $DaftarSatuan = [];
    $NamaDipakai  = [mb_strtolower($satuan_barang, 'UTF-8')];
    foreach ($InputSatuan as $nomor => $isi) {
        $_POST['nama_satuan_multi'] = $isi;
        $satuan   = AmbilTeks('nama_satuan_multi', 'Nama satuan multi', 30);
        $konversi = BacaDesimal($InputKonversi[$nomor] ?? null);
        if ($konversi === null || $konversi <= 0) {
            PesanGagal('Konversi satuan ' . $satuan . ' harus lebih dari 0 dengan maksimal dua angka desimal.');
        }
        if (in_array(mb_strtolower($satuan, 'UTF-8'), $NamaDipakai, true)) {
            PesanGagal('Satuan ' . $satuan . ' sudah dipakai pada barang ini.');
        }
        $NamaDipakai[]  = mb_strtolower($satuan, 'UTF-8');
        $DaftarSatuan[] = [$satuan, $konversi];
    }
?>
