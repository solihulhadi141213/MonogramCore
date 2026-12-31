<?php
    // Berkas pendukung: perubahan stok barang dan batch, dipakai fitur yang mengurangi atau menambah stok.
    // Dimuat setelah ../Akses/_ValidasiRequest.php karena memakai Esc() dan PesanGagal().
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include_once __DIR__ . "/_FungsiBarang.php";

    // Mengunci baris barang atau batch dari ID terkecil agar dua proses tidak saling menunggu.
    // $tabel hanya berasal dari kode program; hasilnya memakai ID sebagai kunci.
    function KunciBarisStok($Conn, $tabel, $daftarId) {
        $daftarId = array_values(array_unique(array_filter(array_map('intval', $daftarId))));
        if (empty($daftarId)) {
            return [];
        }
        $kolom = 'id_' . $tabel;
        $stmt  = $Conn->prepare("SELECT * FROM `{$tabel}` WHERE `{$kolom}` IN (" . implode(',', array_fill(0, count($daftarId), '?')) . ") ORDER BY `{$kolom}` ASC FOR UPDATE");
        $stmt->bind_param(str_repeat('i', count($daftarId)), ...$daftarId);
        $stmt->execute();
        $daftar = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), null, $kolom);
        $stmt->close();
        return $daftar;
    }

    // Menyusun perubahan stok dari rincian transaksi; $arah -1 untuk barang keluar dan 1 untuk barang masuk
    function PerubahanStok($daftarRincian, $arah) {
        $perubahan = [];
        foreach ($daftarRincian as $rincian) {
            $perubahan[] = [
                'id_barang'       => (int)($rincian['id_barang'] ?? 0),
                'id_barang_bacth' => (int)($rincian['id_barang_bacth'] ?? 0),
                'jumlah'          => $arah * round((float)$rincian['qty'] * (float)$rincian['konversi'], 2)
            ];
        }
        return $perubahan;
    }

    // Menjumlahkan perubahan untuk barang atau batch yang sama; data yang sudah dihapus (ID kosong) dilewati
    function GabungPerubahanStok($perubahan, $kolom) {
        $gabungan = [];
        foreach ($perubahan as $baris) {
            if ($baris[$kolom] > 0) {
                $gabungan[$baris[$kolom]] = round(($gabungan[$baris[$kolom]] ?? 0) + $baris['jumlah'], 2);
            }
        }
        return $gabungan;
    }

    // Mengubah stok barang dan QTY batch sekaligus; dijalankan di dalam transaksi setelah kas dan transaksi dikunci.
    // Untuk edit, gabungkan pengembalian stok lama dan pengurangan stok baru dalam satu panggilan.
    // Mengembalikan daftar alasan penolakan; jika tidak kosong, tidak ada stok yang diubah dan pemanggil wajib rollback.
    function UbahStok($Conn, $perubahan) {
        $ubahBarang = GabungPerubahanStok($perubahan, 'id_barang');
        $ubahBatch  = GabungPerubahanStok($perubahan, 'id_barang_bacth');
        $barang     = KunciBarisStok($Conn, 'barang', array_keys($ubahBarang));
        $batch      = KunciBarisStok($Conn, 'barang_bacth', array_keys($ubahBatch));

        // Periksa semua barang dan batch dulu agar seluruh kekurangan tampil bersamaan
        $gagal     = [];
        $stokBaru  = [];
        $batchBaru = [];
        foreach ($ubahBarang as $id => $jumlah) {
            if (empty($barang[$id])) {
                $gagal[] = 'Salah satu barang sudah dihapus.';
                continue;
            }
            $stokBaru[$id] = round((float)$barang[$id]['stok_barang'] + $jumlah, 2);
            if ($jumlah < 0 && $stokBaru[$id] < 0) {
                $gagal[] = 'Stok ' . $barang[$id]['nama_barang'] . ' tidak cukup. Tersedia ' . FormatAngka($barang[$id]['stok_barang']) . ' ' . $barang[$id]['satuan_barang'] . ', dibutuhkan ' . FormatAngka(-$jumlah) . '.';
            } elseif ($stokBaru[$id] > BATAS_ANGKA_BARANG) {
                $gagal[] = 'Stok ' . $barang[$id]['nama_barang'] . ' melebihi batas yang diperbolehkan.';
            }
        }
        foreach ($ubahBatch as $id => $jumlah) {
            if (empty($batch[$id])) {
                $gagal[] = 'Salah satu batch sudah dihapus.';
                continue;
            }
            $batchBaru[$id] = round((float)$batch[$id]['qty_batch'] + $jumlah, 2);
            if ($jumlah < 0 && $batchBaru[$id] < 0) {
                $gagal[] = 'QTY batch ' . $batch[$id]['no_batch'] . ' tidak cukup. Tersedia ' . FormatAngka($batch[$id]['qty_batch']) . ', dibutuhkan ' . FormatAngka(-$jumlah) . '.';
            }
        }
        if (!empty($gagal)) {
            return $gagal;
        }

        // Simpan stok, lalu sesuaikan status batch: habis menjadi Terjual, terisi kembali menjadi Terdaftar
        $stmt = $Conn->prepare("UPDATE barang SET stok_barang = ? WHERE id_barang = ?");
        foreach ($stokBaru as $id => $stok) {
            $stmt->bind_param("di", $stok, $id);
            $stmt->execute();
        }
        $stmt->close();
        $stmt = $Conn->prepare("UPDATE barang_bacth SET qty_batch = ?, status = ? WHERE id_barang_bacth = ?");
        foreach ($batchBaru as $id => $qty) {
            $status = $batch[$id]['status'];
            if ($status === 'Terdaftar' && $qty <= 0) {
                $status = 'Terjual';
            } elseif ($status === 'Terjual' && $qty > 0) {
                $status = 'Terdaftar';
            }
            $stmt->bind_param("dsi", $qty, $status, $id);
            $stmt->execute();
        }
        $stmt->close();
        return [];
    }

    // Menghitung harga pokok rata-rata setelah nilai pembelian berubah. $lama dan $baru berisi ['qty', 'nilai'] dalam satuan utama:
    // pembelian baru hanya mengisi $baru, hapus dan retur hanya mengisi $lama, sedangkan edit mengisi keduanya.
    // Barang yang sudah terjual tidak ikut dinilai ulang. Harga pokok lama dipertahankan jika stok habis atau hasilnya tidak wajar.
    function HitungHargaPokok($stok, $harga, $lama, $baru) {
        if (round($lama['qty'] - $baru['qty'], 2) == 0 && round($lama['nilai'] - $baru['nilai'], 2) == 0) {
            return $harga;
        }
        $stok     = max(0.0, (float)$stok);
        $stokBaru = round($stok - $lama['qty'] + $baru['qty'], 2);
        if ($stokBaru <= 0) {
            return $harga;
        }

        // Stok selain pembelian ini; tanpa harga pokok sebelumnya, stok tersebut dianggap seharga pembelian
        $sisa      = max(0.0, round($stok - $lama['qty'], 2));
        $biaya     = $baru['qty'] > 0 ? $baru['nilai'] / $baru['qty'] : null;
        $acuan     = $harga === null ? (float)($biaya ?? 0) : (float)$harga;
        $nilaiSisa = $stok * $acuan - $lama['nilai'];
        if ($sisa > 0 && $nilaiSisa <= 0) {
            $nilaiSisa = $sisa * $acuan;
        }
        $nilai = ($sisa > 0 ? $nilaiSisa : 0) + ($stokBaru - $sisa) * (float)($biaya ?? 0);
        $hasil = round($nilai / $stokBaru, 2);
        return $hasil > 0 ? $hasil : $harga;
    }

    // Menyimpan harga pokok rata-rata; dipanggil sebelum UbahStok() di dalam transaksi karena memerlukan stok sebelum berubah.
    // Rincian berisi total setelah diskon tanpa PPN. Pembulatan sepersekian rupiah mengikuti dua angka desimal pada tabel barang.
    function UbahHargaPokok($Conn, $rincianLama, $rincianBaru) {
        $perubahan = [];
        foreach (['lama' => $rincianLama, 'baru' => $rincianBaru] as $bagian => $daftar) {
            foreach ($daftar as $rincian) {
                $id = (int)($rincian['id_barang'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                $perubahan[$id] ??= ['lama' => ['qty' => 0.0, 'nilai' => 0.0], 'baru' => ['qty' => 0.0, 'nilai' => 0.0]];
                $perubahan[$id][$bagian]['qty']   += round((float)$rincian['qty'] * (float)$rincian['konversi'], 2);
                $perubahan[$id][$bagian]['nilai'] += (float)$rincian['total'];
            }
        }
        $stmt = $Conn->prepare("UPDATE barang SET harga_beli = ? WHERE id_barang = ?");
        foreach (KunciBarisStok($Conn, 'barang', array_keys($perubahan)) as $id => $barang) {
            $harga = HitungHargaPokok($barang['stok_barang'], $barang['harga_beli'], $perubahan[$id]['lama'], $perubahan[$id]['baru']);
            if ($harga !== $barang['harga_beli']) {
                $stmt->bind_param("di", $harga, $id);
                $stmt->execute();
            }
        }
        $stmt->close();
    }

    // Mengambil batch yang dapat dijual pada sebuah tanggal (Y-m-d), diurutkan dari yang paling dekat kedaluwarsa
    function BatchDapatDijual($Conn, $id_barang, $tanggal) {
        $stmt = $Conn->prepare("SELECT id_barang_bacth, no_batch, expired_date, qty_batch FROM barang_bacth WHERE id_barang = ? AND status = 'Terdaftar' AND qty_batch > 0 AND expired_date > ? ORDER BY expired_date ASC, id_barang_bacth ASC");
        $stmt->bind_param("is", $id_barang, $tanggal);
        $stmt->execute();
        $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $daftar;
    }
?>
