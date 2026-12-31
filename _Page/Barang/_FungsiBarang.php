<?php
    // Berkas pendukung: fungsi bersama untuk Kategori Harga, Master Barang, Kode Batch, dan Diskon.
    // Dimuat setelah ../Akses/_ValidasiRequest.php karena memakai Esc() dan PesanGagal().
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Batas kolom decimal(15,2) pada database
    const BATAS_ANGKA_BARANG = 9999999999999.99;

    // Karakter kode barang dibatasi agar dapat dicetak sebagai barcode
    const POLA_KODE_BARANG = '/^[A-Za-z0-9._\/-]+$/D';

    // Jumlah maksimal satuan multi pada satu barang
    const MAKSIMAL_SATUAN_MULTI = 10;

    // Jumlah maksimal foto pada satu barang
    const MAKSIMAL_FOTO_BARANG = 5;

    // Menampilkan angka format Indonesia tanpa nol berlebih, contoh: 1200.50 menjadi 1.200,5
    function FormatAngka($nilai) {
        $teks = number_format((float)$nilai, 2, ',', '.');
        return rtrim(rtrim($teks, '0'), ',');
    }

    // Menampilkan nominal rupiah, contoh: Rp 25.000
    function TampilRupiah($nilai) {
        return 'Rp ' . FormatAngka($nilai);
    }

    // Menyiapkan nilai untuk .input-rupiah tanpa pecahan, contoh: 25.000; kosong jika belum ada harga
    function RupiahUntukInput($nilai) {
        return $nilai === null ? '' : number_format((float)$nilai, 0, ',', '.');
    }

    // Membaca nominal rupiah berformat 00.000 menjadi angka; mengembalikan null jika formatnya salah
    function BacaRupiah($teks) {
        $teks = is_scalar($teks) ? trim((string)$teks) : '';
        if (!preg_match('/^(\d+|\d{1,3}(\.\d{3})+)$/D', $teks)) {
            return null;
        }
        $angka = (float)str_replace('.', '', $teks);
        return $angka <= BATAS_ANGKA_BARANG ? $angka : null;
    }

    // Membaca angka desimal positif dari input number (maksimal dua digit desimal); null jika formatnya salah
    function BacaDesimal($teks) {
        $teks = is_scalar($teks) ? trim((string)$teks) : '';
        if (!preg_match('/^\d+(\.\d{1,2})?$/D', $teks)) {
            return null;
        }
        $angka = (float)$teks;
        return $angka <= BATAS_ANGKA_BARANG ? $angka : null;
    }

    // Menghitung stok dalam satuan multi, contoh: 12 PCS dengan konversi Box 10 menjadi 1,2 Box
    function StokSatuanMulti($stok, $konversi) {
        return (float)$konversi > 0 ? round((float)$stok / (float)$konversi, 2) : 0.0;
    }

    // Menghitung harga setelah potongan diskon persen
    function HargaSetelahDiskon($harga, $persen) {
        return round((float)$harga - ((float)$harga * (float)$persen / 100), 2);
    }

    // Mengambil semua kategori harga beserta harga jual sebuah barang; harga bernilai null jika belum diisi
    function HargaPerKategori($Conn, $id_barang = 0) {
        $stmt = $Conn->prepare("
            SELECT k.id_barang_kategori_harga, k.kategori_harga, h.harga
            FROM barang_kategori_harga k
            LEFT JOIN barang_harga h ON h.id_barang_kategori_harga = k.id_barang_kategori_harga AND h.id_barang = ?
            ORDER BY k.id_barang_kategori_harga ASC
        ");
        $stmt->bind_param("i", $id_barang);
        $stmt->execute();
        $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $daftar;
    }

    // Mengambil daftar satuan multi sebuah barang
    function SatuanMultiBarang($Conn, $id_barang) {
        $stmt = $Conn->prepare("SELECT satuan_multi, konversi_multi FROM barang_satuan WHERE id_barang = ? ORDER BY id_barang_satuan ASC");
        $stmt->bind_param("i", $id_barang);
        $stmt->execute();
        $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $daftar;
    }

    // Mengganti seluruh harga jual barang; $daftarHarga berisi [id kategori harga => harga]
    // Dijalankan di dalam transaksi oleh pemanggil
    function GantiHargaBarang($Conn, $id_barang, $daftarHarga) {
        $stmt = $Conn->prepare("DELETE FROM barang_harga WHERE id_barang = ?");
        $stmt->bind_param("i", $id_barang);
        $stmt->execute();
        $stmt->close();
        $stmt = $Conn->prepare("INSERT INTO barang_harga (id_barang, id_barang_kategori_harga, harga) VALUES (?, ?, ?)");
        foreach ($daftarHarga as $id_kategori => $harga) {
            $stmt->bind_param("iis", $id_barang, $id_kategori, $harga);
            $stmt->execute();
        }
        $stmt->close();
    }

    // Mengganti seluruh satuan multi barang; $daftarSatuan berisi [nama satuan, konversi]
    // Dijalankan di dalam transaksi oleh pemanggil
    function GantiSatuanBarang($Conn, $id_barang, $daftarSatuan) {
        $stmt = $Conn->prepare("DELETE FROM barang_satuan WHERE id_barang = ?");
        $stmt->bind_param("i", $id_barang);
        $stmt->execute();
        $stmt->close();
        $stmt = $Conn->prepare("INSERT INTO barang_satuan (id_barang, satuan_multi, konversi_multi) VALUES (?, ?, ?)");
        foreach ($daftarSatuan as [$satuan, $konversi]) {
            $stmt->bind_param("iss", $id_barang, $satuan, $konversi);
            $stmt->execute();
        }
        $stmt->close();
    }

    // Menampilkan penanda jika stok habis atau sudah mencapai batas minimum
    function LabelStok($barang) {
        if ((float)$barang['stok_barang'] > (float)$barang['stok_minimum']) {
            return '';
        }
        return (float)$barang['stok_barang'] <= 0
            ? ' <span class="badge bg-danger">Stok Habis</span>'
            : ' <span class="badge bg-warning text-dark">Stok Menipis</span>';
    }

    // Lokasi penyimpanan foto barang
    function FolderFotoBarang() {
        return __DIR__ . '/../../assets/img/Barang/';
    }

    // Alamat foto barang untuk atribut src dan href
    function UrlFotoBarang($nama) {
        return 'assets/img/Barang/' . Esc(rawurlencode((string)$nama));
    }

    // Mengambil daftar foto barang; foto dengan ID terkecil adalah foto utama
    function FotoBarang($Conn, $id_barang) {
        $stmt = $Conn->prepare("SELECT id_barang_foto, caption_foto, file_foto FROM barang_foto WHERE id_barang = ? ORDER BY id_barang_foto ASC");
        $stmt->bind_param("i", $id_barang);
        $stmt->execute();
        $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $daftar;
    }

    // Memindahkan file foto yang sudah diperiksa ke folder barang; mengembalikan daftar foto beserta nama file barunya
    // Jika salah satu gagal, file yang sudah dipindahkan dihapus kembali
    function PindahkanFotoBarang($daftarFoto) {
        foreach ($daftarFoto as $i => $foto) {
            $nama = bin2hex(random_bytes(16)) . '.' . $foto['ekstensi'];
            if (!move_uploaded_file($foto['tmp_name'], FolderFotoBarang() . $nama)) {
                foreach (array_slice($daftarFoto, 0, $i) as $terpindah) {
                    HapusFotoBarang($terpindah['file']);
                }
                PesanGagal('Foto gagal disimpan pada server.');
            }
            $daftarFoto[$i]['file'] = $nama;
        }
        return $daftarFoto;
    }

    // Menyimpan foto baru, caption, penghapusan, dan foto utama; dijalankan di dalam transaksi oleh pemanggil
    // Mengembalikan nama file yang boleh dihapus setelah transaksi berhasil
    function SimpanFotoBarang($Conn, $id_barang, $fotoBaru, $captionLama = [], $dihapus = [], $utama = '') {
        $fileDihapus = [];
        foreach (FotoBarang($Conn, $id_barang) as $foto) {
            $id_foto = (int)$foto['id_barang_foto'];
            if (in_array($id_foto, $dihapus, true)) {
                $stmt = $Conn->prepare("DELETE FROM barang_foto WHERE id_barang_foto = ?");
                $stmt->bind_param("i", $id_foto);
                $fileDihapus[] = $foto['file_foto'];
            } elseif (array_key_exists($id_foto, $captionLama)) {
                $stmt = $Conn->prepare("UPDATE barang_foto SET caption_foto = ? WHERE id_barang_foto = ?");
                $stmt->bind_param("si", $captionLama[$id_foto], $id_foto);
            } else {
                continue;
            }
            $stmt->execute();
            $stmt->close();
        }
        $stmt = $Conn->prepare("INSERT INTO barang_foto (id_barang, caption_foto, file_foto) VALUES (?, ?, ?)");
        foreach ($fotoBaru as $foto) {
            $stmt->bind_param("iss", $id_barang, $foto['caption'], $foto['file']);
            $stmt->execute();
        }
        $stmt->close();

        // Tukar isi foto terpilih dengan foto pertama agar menjadi foto utama
        $daftar  = FotoBarang($Conn, $id_barang);
        $pilihan = null;
        foreach ($daftar as $foto) {
            if ((string)$foto['id_barang_foto'] === $utama) {
                $pilihan = $foto;
            }
        }
        if ($pilihan !== null && $pilihan !== $daftar[0]) {
            $stmt = $Conn->prepare("UPDATE barang_foto SET caption_foto = ?, file_foto = ? WHERE id_barang_foto = ?");
            foreach ([[$pilihan, $daftar[0]], [$daftar[0], $pilihan]] as [$isi, $tujuan]) {
                $stmt->bind_param("ssi", $isi['caption_foto'], $isi['file_foto'], $tujuan['id_barang_foto']);
                $stmt->execute();
            }
            $stmt->close();
        }
        return $fileDihapus;
    }

    // Menampilkan penanda batch yang sudah kedaluwarsa atau memasuki masa pengingat, menurut tanggal lokal pengguna
    function LabelKedaluwarsa($batch) {
        if ($batch['status'] !== 'Terdaftar') {
            return '';
        }
        $hariIni = WaktuLokal('Y-m-d');
        if ($batch['expired_date'] <= $hariIni) {
            return ' <span class="badge bg-danger">Kedaluwarsa</span>';
        }
        return $batch['reminder_date'] <= $hariIni ? ' <span class="badge bg-warning text-dark">Segera Kedaluwarsa</span>' : '';
    }

    // Membaca tanggal berformat Y-m-d; mengembalikan null jika tanggal tidak ada pada kalender
    function BacaTanggal($teks) {
        if (!is_string($teks) || !preg_match('/^(20\d{2})-(\d{2})-(\d{2})$/D', $teks, $bagian)) {
            return null;
        }
        return checkdate((int)$bagian[2], (int)$bagian[3], (int)$bagian[1]) ? $teks : null;
    }

    // Menampilkan kolom tanggal tanpa jam, contoh: 31/12/2026
    function TampilTanggal($tanggal) {
        return implode('/', array_reverse(explode('-', (string)$tanggal)));
    }

    // Menghapus file foto barang dari server
    function HapusFotoBarang($nama) {
        $nama = basename((string)$nama);
        $file = FolderFotoBarang() . $nama;
        if ($nama !== '' && $nama[0] !== '.' && is_file($file)) {
            @unlink($file);
        }
    }
?>
