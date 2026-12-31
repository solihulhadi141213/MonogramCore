<?php
    // Berkas pendukung: fungsi bersama untuk Kategori Harga, Master Barang, Kode Batch, dan Diskon.
    // Dimuat setelah ../Akses/_ValidasiRequest.php karena memakai Esc() dan PesanGagal().
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Batas kolom decimal(15,2) pada database
    const BATAS_ANGKA_BARANG = 9999999999999.99;

    // Jumlah maksimal satuan multi pada satu barang
    const MAKSIMAL_SATUAN_MULTI = 10;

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

    // Menghapus file foto barang dari server
    function HapusFotoBarang($nama) {
        $nama = basename((string)$nama);
        $file = __DIR__ . '/../../assets/img/Barang/' . $nama;
        if ($nama !== '' && $nama[0] !== '.' && is_file($file)) {
            @unlink($file);
        }
    }
?>
