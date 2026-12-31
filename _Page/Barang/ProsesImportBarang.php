<?php
    // Validasi sesi, izin, token CSRF, dan file sebelum membaca data
    $KodeIzin  = 'Import Barang';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiBarang.php";
    include "_FungsiExcel.php";
    include "_KolomImport.php";
    $sheet = BukaFileImport('file_barang', 'Data Barang');

    // Pastikan judul kolom tetap sama dengan template
    $PesanJudul = 'Judul kolom tidak sesuai. Unduh template terbaru dan jangan mengubah nama atau urutan kolom.';
    $nomor      = 1;
    foreach (KOLOM_IMPORT_BARANG as [$judul]) {
        if (strcasecmp(TeksSel(NilaiSel($sheet, $nomor, 1)), $judul) !== 0) {
            PesanGagal($PesanJudul);
        }
        $nomor++;
    }

    // Cocokkan kolom harga jual dengan kategori harga yang terdaftar
    $KategoriHarga = [];
    foreach (HargaPerKategori($Conn) as $kategori) {
        $KategoriHarga[mb_strtolower(AWALAN_KOLOM_HARGA . $kategori['kategori_harga'], 'UTF-8')] = $kategori;
    }
    $KolomHarga  = [];
    $kolomJumlah = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
    for (; $nomor <= $kolomJumlah; $nomor++) {
        $judul = TeksSel(NilaiSel($sheet, $nomor, 1));
        $kunci = mb_strtolower($judul, 'UTF-8');
        if ($judul === '') {
            continue;
        }
        if (!isset($KategoriHarga[$kunci])) {
            PesanGagal('Kolom "' . mb_strimwidth($judul, 0, 80, '...', 'UTF-8') . '" tidak sesuai dengan kategori harga yang terdaftar. Unduh template terbaru.');
        }
        $KolomHarga[$nomor] = $KategoriHarga[$kunci];
        unset($KategoriHarga[$kunci]);
    }

    // Memeriksa satu baris; mengembalikan [data barang, harga jual, daftar kesalahan]
    $PeriksaBaris = function ($isi, $isiHarga) use ($KolomHarga) {
        $data  = [];
        $error = [];

        // Setiap teks berisi [label, panjang maksimal, karakter yang ditolak, wajib diisi]
        $aturan = [
            'kode_barang'      => ['Kode barang', 50, '', true],
            'nama_barang'      => ['Nama barang', 255, '<>', true],
            'kategori_barang'  => ['Kategori', 100, '<>', true],
            'satuan_barang'    => ['Satuan', 30, '<>"', true],
            'deskripsi_barang' => ['Deskripsi', 2000, '<>', false]
        ];
        foreach ($aturan as $nama => [$label, $maksimal, $ditolak, $wajib]) {
            $teks        = TeksSel($isi[$nama]);
            $data[$nama] = $teks === '' ? null : $teks;
            if ($teks === '' && $wajib) {
                $error[] = $label . ' kosong';
            } elseif (mb_strlen($teks, 'UTF-8') > $maksimal) {
                $error[] = $label . ' lebih dari ' . $maksimal . ' karakter';
            } elseif ($ditolak !== '' && strpbrk($teks, $ditolak) !== false) {
                $error[] = $label . ' memuat karakter ' . implode(' ', str_split($ditolak));
            }
        }
        if ($data['kode_barang'] !== null && !preg_match(POLA_KODE_BARANG, $data['kode_barang'])) {
            $error[] = 'Kode barang memuat karakter yang tidak diizinkan';
        }

        // Stok yang dikosongkan dianggap nol
        foreach (['stok_barang' => 'Stok', 'stok_minimum' => 'Stok minimum'] as $nama => $label) {
            $data[$nama] = TeksSel($isi[$nama]) === '' ? 0.0 : DesimalSel($isi[$nama]);
            if ($data[$nama] === null) {
                $error[] = $label . ' harus angka nol atau lebih, maksimal dua angka desimal';
            }
        }
        $data['harga_beli'] = RupiahSel($isi['harga_beli']);
        if ($data['harga_beli'] === null) {
            $error[] = 'Harga pokok wajib diisi angka bulat';
        }

        // Harga jual yang dikosongkan berarti tidak dijual pada kategori tersebut
        $harga = [];
        foreach ($isiHarga as $nomor => $nilai) {
            if (TeksSel($nilai) === '') {
                continue;
            }
            $angka = RupiahSel($nilai);
            if ($angka === null) {
                $error[] = 'Harga jual ' . $KolomHarga[$nomor]['kategori_harga'] . ' harus angka bulat';
            }
            $harga[(int)$KolomHarga[$nomor]['id_barang_kategori_harga']] = $angka;
        }
        return [$data, $harga, $error];
    };

    // Simpan baris yang valid dalam satu transaksi; baris bermasalah dilewati dan dicatat
    $JumlahSimpan = 0;
    $Catatan      = [];
    try {
        $Conn->begin_transaction();
        $stmt = $Conn->prepare("INSERT INTO barang (kode_barang, nama_barang, kategori_barang, deskripsi_barang, satuan_barang, harga_beli, stok_barang, stok_minimum) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        for ($baris = 2, $akhir = $sheet->getHighestDataRow(); $baris <= $akhir; $baris++) {
            $isi   = [];
            $nomor = 1;
            foreach (KOLOM_IMPORT_BARANG as $nama => $kolom) {
                $isi[$nama] = NilaiSel($sheet, $nomor++, $baris);
            }
            $isiHarga = [];
            foreach ($KolomHarga as $nomor => $kategori) {
                $isiHarga[$nomor] = NilaiSel($sheet, $nomor, $baris);
            }
            if (implode('', array_map('TeksSel', array_merge(array_values($isi), array_values($isiHarga)))) === '') {
                continue;
            }
            [$data, $harga, $error] = $PeriksaBaris($isi, $isiHarga);

            // Kode kembar di dalam file ikut terdeteksi karena baris sebelumnya sudah tersimpan
            if (empty($error) && SudahDipakai($Conn, 'barang', 'kode_barang', $data['kode_barang'], 'id_barang', '0')) {
                $error[] = 'Kode barang ' . $data['kode_barang'] . ' sudah terdaftar';
            }
            if (!empty($error)) {
                $Catatan[$baris] = implode('; ', $error);
                continue;
            }
            $stmt->bind_param("ssssssss", $data['kode_barang'], $data['nama_barang'], $data['kategori_barang'], $data['deskripsi_barang'], $data['satuan_barang'], $data['harga_beli'], $data['stok_barang'], $data['stok_minimum']);
            $stmt->execute();
            $id_barang = (int)$Conn->insert_id;
            if ($harga) {
                GantiHargaBarang($Conn, $id_barang, $harga);
            }
            $JumlahSimpan++;
        }
        $stmt->close();
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        // Kode 1062: kode barang yang sama disimpan pengguna lain saat import berlangsung
        if ($e->getCode() === 1062) {
            PesanGagal('Salah satu kode barang baru saja didaftarkan pengguna lain. Belum ada data yang diimpor, silakan ulangi.');
        }
        PesanErrorServer('Import barang', $e);
    }

    // Tampilkan hasil import beserta baris yang perlu diperbaiki
    if ($JumlahSimpan > 0) {
        addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Barang', 'Import Barang');
    }
    TampilHasilImport($JumlahSimpan, 'barang', $Catatan);
?>
