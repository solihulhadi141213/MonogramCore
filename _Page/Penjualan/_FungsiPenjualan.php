<?php
    // Berkas pendukung: perhitungan yang dipakai bersama oleh Penjualan dan Retur Penjualan.
    // Dimuat setelah ../Akses/_ValidasiRequest.php karena memakai Esc() dan PesanGagal().
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include_once __DIR__ . "/../Barang/_FungsiStok.php";
    include_once __DIR__ . "/../TransaksiOperasional/_FungsiTransaksiOperasional.php";

    // Satu baris per transaksi penjualan atau retur penjualan beserta tanggal temponya
    const SUMBER_PENJUALAN = "(SELECT tr.*, tp.tanggal_tempo, tp.tanggal_peringatan
        FROM transaksi tr
        LEFT JOIN transaksi_tempo tp ON tp.id_transaksi = tr.id_transaksi
        WHERE tr.kategori_transaksi IN ('Penjualan', 'Retur Penjualan'))";

    // Kolom yang dicari dan kolom tambahan yang boleh dipakai untuk mengurutkan
    const CARI_PENJUALAN   = ['kode_transaksi', 'nama_anggota'];
    const URUTAN_PENJUALAN = ['datetime_transaksi', 'jumlah', 'pembayaran', 'selisih', 'tanggal_tempo'];

    // Pilihan kategori dan status pada filter
    const KATEGORI_PENJUALAN = ['Penjualan', 'Retur Penjualan'];
    const STATUS_PENJUALAN   = ['Lunas' => 'Lunas', 'Piutang' => 'Piutang', 'Utang' => 'Utang retur', 'Mendekati' => 'Mendekati tempo', 'Lewat' => 'Lewat tempo'];

    // Mengambil satu transaksi penjualan atau retur; null jika tidak ditemukan
    function AmbilPenjualan($Conn, $id) {
        $stmt = $Conn->prepare("SELECT t.* FROM " . SUMBER_PENJUALAN . " t WHERE t.id_transaksi = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $data;
    }

    // Mengambil transaksi dari ID yang dikirim, proses berhenti jika tidak ditemukan
    function AmbilPenjualanWajib($Conn) {
        $data = AmbilPenjualan($Conn, is_string($_POST['id_transaksi'] ?? null) ? (int)$_POST['id_transaksi'] : 0);
        if (empty($data)) {
            PesanGagal('Transaksi penjualan tidak ditemukan.');
        }
        return $data;
    }

    // Menyusun syarat dari filter kategori, status, dan tanggal lokal pengguna; dipakai juga oleh Pembelian dengan kategorinya sendiri
    function SyaratPenjualan($pilihanKategori = KATEGORI_PENJUALAN) {
        $syarat   = [];
        $kategori = $_POST['kategori'] ?? '';
        if (in_array($kategori, $pilihanKategori, true)) {
            $syarat[] = "t.kategori_transaksi = '{$kategori}'";
        }
        $hariIni = WaktuLokal('Y-m-d');
        $status  = [
            'Lunas'     => "t.status = 'Lunas'",
            'Piutang'   => "t.status = 'Piutang'",
            'Utang'     => "t.status = 'Utang'",
            'Mendekati' => "t.status <> 'Lunas' AND t.tanggal_peringatan <= '{$hariIni}' AND t.tanggal_tempo >= '{$hariIni}'",
            'Lewat'     => "t.status <> 'Lunas' AND t.tanggal_tempo < '{$hariIni}'"
        ];
        $pilihan = $_POST['status'] ?? '';
        if (is_string($pilihan) && isset($status[$pilihan])) {
            $syarat[] = $status[$pilihan];
        }
        foreach (['dari' => ['>=', 0], 'sampai' => ['<', 1]] as $nama => [$operator, $batas]) {
            $rentang = is_string($_POST[$nama] ?? null) && strlen($_POST[$nama]) === 10 ? RentangUtc($_POST[$nama]) : null;
            if ($rentang !== null) {
                $syarat[] = "t.datetime_transaksi {$operator} '{$rentang[$batas]}'";
            }
        }
        return implode(' AND ', $syarat);
    }

    // Menyusun lanjutan query export sesuai filter tabel tanpa batas halaman; $gabung menambahkan tabel lain sebelum syarat.
    // $sumber berisi [sumber data, kolom pencarian, kolom urutan, pilihan kategori] dan diisi sendiri oleh Pembelian.
    function QueryExportPenjualan($Conn, $gabung = '', $sumber = [SUMBER_PENJUALAN, CARI_PENJUALAN, URUTAN_PENJUALAN, KATEGORI_PENJUALAN]) {
        [$tabel, $kolomCari, $kolomUrut, $kategori] = $sumber;
        $syarat  = array_filter([SyaratPenjualan($kategori)]);
        $keyword = is_string($_POST['keyword'] ?? null) ? trim($_POST['keyword']) : '';
        if ($keyword !== '') {
            $cari     = $Conn->real_escape_string(addcslashes($keyword, '%_\\'));
            $syarat[] = '(' . implode(' OR ', array_map(fn($kolom) => "t.{$kolom} LIKE '%{$cari}%'", $kolomCari)) . ')';
        }
        $urutan = in_array($_POST['OrderBy'] ?? '', array_merge($kolomCari, $kolomUrut), true) ? $_POST['OrderBy'] : 'id_transaksi';
        $arah   = ($_POST['ShortBy'] ?? '') === 'ASC' ? 'ASC' : 'DESC';
        return 'FROM ' . $tabel . " t {$gabung} " . ($syarat ? 'WHERE ' . implode(' AND ', $syarat) : '') . " ORDER BY t.{$urutan} {$arah}, t.id_transaksi DESC";
    }

    // Menampilkan kategori transaksi sebagai badge
    function LabelKategoriPenjualan($kategori) {
        return $kategori === 'Penjualan' ? '<span class="badge bg-primary">Penjualan</span>' : '<span class="badge bg-warning text-dark">Retur</span>';
    }

    // Menampilkan nama member; pembeli tanpa member ditulis Umum
    function NamaMember($data) {
        $nama = trim((string)$data['nama_anggota']);
        if ($nama === '') {
            return 'Umum';
        }
        return Esc($nama) . (empty($data['id_anggota']) ? '<br><small class="text-muted">Data member sudah dihapus</small>' : '');
    }

    // Mengambil rincian barang beserta nomor batch
    function AmbilRincianPenjualan($Conn, $id_transaksi) {
        $stmt = $Conn->prepare("SELECT r.*, b.no_batch FROM transaksi_rincian r LEFT JOIN barang_bacth b ON b.id_barang_bacth = r.id_barang_bacth WHERE r.id_transaksi = ? ORDER BY r.id_transaksi_rincian ASC");
        $stmt->bind_param("i", $id_transaksi);
        $stmt->execute();
        $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $daftar;
    }

    // Menyimpan rincian beserta salinan data barang; dijalankan di dalam transaksi database oleh pemanggil
    function SimpanRincianPenjualan($Conn, $id_transaksi, $daftar) {
        $stmt = $Conn->prepare("INSERT INTO transaksi_rincian (id_transaksi, id_barang, kode_barang, nama_barang, id_barang_bacth, harga_beli, harga, qty, satuan, konversi, sub_total, diskon_persen, diskon_rp, total, ppn_rp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($daftar as $baris) {
            $id_batch = (int)$baris['id_barang_bacth'] ?: null;
            $qty      = number_format((float)$baris['qty'], 2, '.', '');
            $konversi = number_format((float)$baris['konversi'], 2, '.', '');
            $stmt->bind_param("iissisisssiiiii", $id_transaksi, $baris['id_barang'], $baris['kode_barang'], $baris['nama_barang'], $id_batch, $baris['harga_beli'], $baris['harga'], $qty, $baris['satuan'], $konversi, $baris['sub_total'], $baris['diskon_persen'], $baris['diskon_rp'], $baris['total'], $baris['ppn_rp']);
            $stmt->execute();
        }
        $stmt->close();
    }

    // Menyimpan PPN transaksi; tidak dicatat jika nilainya 0
    function SimpanPpn($Conn, $id_transaksi, $persen, $nilai) {
        if ($nilai <= 0) {
            return;
        }
        $persen = number_format($persen, 2, '.', '');
        $stmt   = $Conn->prepare("INSERT INTO transaksi_ppn (id_transaksi, ppn_persen, ppn_rp) VALUES (?, ?, ?)");
        $stmt->bind_param("isi", $id_transaksi, $persen, $nilai);
        $stmt->execute();
        $stmt->close();
    }

    // Mengambil PPN transaksi; bernilai 0 jika transaksi tidak memakai PPN
    function AmbilPpn($Conn, $id_transaksi) {
        $data = AmbilBaris($Conn, 'transaksi_ppn', 'id_transaksi', (string)$id_transaksi);
        return ['persen' => (float)($data['ppn_persen'] ?? 0), 'rp' => (int)($data['ppn_rp'] ?? 0)];
    }

    // Mengambil retur yang terhubung: daftar retur dari sebuah penjualan atau pembelian, atau transaksi asal dari sebuah retur
    function AmbilReturTerkait($Conn, $transaksi) {
        $asal = in_array($transaksi['kategori_transaksi'], ['Penjualan', 'Pembelian'], true);
        $stmt = $Conn->prepare("SELECT tr.potong_piutang, tr.kondisi_barang, t.id_transaksi, t.kode_transaksi, t.datetime_transaksi, t.jumlah, r.nama_barang, r.qty, r.satuan
            FROM transaksi_retur tr
            JOIN transaksi t ON t.id_transaksi = tr." . ($asal ? 'id_transaksi_retur' : 'id_transaksi_referensi_retur') . "
            JOIN transaksi_rincian r ON r.id_transaksi = tr.id_transaksi_retur
            WHERE tr." . ($asal ? 'id_transaksi_referensi_retur' : 'id_transaksi_retur') . " = ? ORDER BY t.datetime_transaksi ASC, t.id_transaksi ASC");
        $stmt->bind_param("i", $transaksi['id_transaksi']);
        $stmt->execute();
        $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $daftar;
    }

    // Mengambil PPN bawaan; dianggap tidak aktif jika pengaturan belum pernah disimpan
    function PengaturanPpn($Conn) {
        $data = $Conn->query("SELECT ppn, ppn_set_persen FROM transaksi_setting ORDER BY id_transaksi_setting ASC LIMIT 1")->fetch_assoc();
        return ['aktif' => ($data['ppn'] ?? '') === 'Aktif', 'persen' => (int)($data['ppn_set_persen'] ?? 0)];
    }

    // Menghitung satu rincian dalam rupiah utuh: subtotal, potongan diskon, dan total.
    // Dihitung dengan bilangan bulat agar pembulatannya sama dengan yang tampil pada form.
    function HitungRincian($harga, $qty, $diskon_persen) {
        $sub_total = intdiv((int)$harga * (int)round((float)$qty * 100) + 50, 100);
        $diskon_rp = intdiv($sub_total * (int)$diskon_persen + 50, 100);
        return ['sub_total' => $sub_total, 'diskon_rp' => $diskon_rp, 'total' => $sub_total - $diskon_rp];
    }

    // Menghitung potongan manual: bagian diskon rupiah di luar diskon persen otomatis.
    // Berlaku untuk baris keranjang (kolom diskon) maupun rincian transaksi (kolom diskon_rp).
    function DiskonManual($baris) {
        $otomatis = HitungRincian($baris['harga'] ?? 0, $baris['qty'] ?? 0, $baris['diskon_persen'] ?? 0)['diskon_rp'];
        return max(0, (int)($baris['diskon_rp'] ?? $baris['diskon'] ?? 0) - $otomatis);
    }

    // Menyusun keterangan diskon, contoh: 10% atau 10% + Rp 5.000; kosong jika tidak ada diskon persen.
    // Selisih sampai 10 rupiah dianggap pembulatan pada nilai retur.
    function KeteranganDiskon($baris) {
        if ((int)$baris['diskon_persen'] <= 0) {
            return '';
        }
        $manual = DiskonManual($baris);
        return (int)$baris['diskon_persen'] . '%' . ($manual > 10 ? ' + ' . TampilRupiah($manual) : '');
    }

    // Membagi PPN ke setiap rincian; jumlah semua bagian selalu sama dengan PPN dari total seluruh rincian
    function BagiPpn($daftarTotal, $ppn_persen) {
        $bagian    = [];
        $kumulatif = 0;
        $terbagi   = 0;
        foreach ($daftarTotal as $kunci => $total) {
            $kumulatif     += $total;
            $ppn            = intdiv($kumulatif * (int)round((float)$ppn_persen * 100) + 5000, 10000);
            $bagian[$kunci] = $ppn - $terbagi;
            $terbagi        = $ppn;
        }
        return $bagian;
    }

    // Menghitung kembalian dan sisa tagihan; pembayaran yang dicatat tidak termasuk kembalian
    function HitungPembayaran($jumlah, $cash) {
        $pembayaran = min($jumlah, $cash);
        return ['pembayaran' => $pembayaran, 'kembalian' => $cash - $pembayaran, 'selisih' => $jumlah - $pembayaran];
    }

    // Mengambil diskon terbesar yang berlaku pada waktu transaksi (UTC); diskon khusus member hanya untuk member aktif
    function DiskonBerlaku($Conn, $id_barang, $waktu, $memberAktif) {
        $member = $memberAktif ? 1 : 0;
        $stmt   = $Conn->prepare("SELECT COALESCE(MAX(diskon), 0) AS diskon FROM barang_diskon WHERE id_barang = ? AND datetime_start <= ? AND datetime_end > ? AND hanya_untuk_member <= ?");
        $stmt->bind_param("issi", $id_barang, $waktu, $waktu, $member);
        $stmt->execute();
        $diskon = (int)$stmt->get_result()->fetch_assoc()['diskon'];
        $stmt->close();
        return $diskon;
    }

    // Menyusun satuan yang dapat dijual: [nama satuan => konversi]; satuan utama selalu bernilai 1
    function SatuanJual($Conn, $barang) {
        $daftar = [$barang['satuan_barang'] => 1.0];
        foreach (SatuanMultiBarang($Conn, (int)$barang['id_barang']) as $satuan) {
            if ((float)$satuan['konversi_multi'] > 0 && !isset($daftar[$satuan['satuan_multi']])) {
                $daftar[$satuan['satuan_multi']] = (float)$satuan['konversi_multi'];
            }
        }
        return $daftar;
    }

    // Mengambil harga jual satuan utama pada sebuah kategori harga; null jika belum diisi
    function HargaJual($Conn, $id_barang, $id_kategori_harga) {
        $stmt = $Conn->prepare("SELECT harga FROM barang_harga WHERE id_barang = ? AND id_barang_kategori_harga = ?");
        $stmt->bind_param("ii", $id_barang, $id_kategori_harga);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return isset($data['harga']) ? (float)$data['harga'] : null;
    }

    // Mengambil QTY dan nominal yang sudah diretur dari satu rincian penjualan
    function SudahDiretur($Conn, $id_transaksi_rincian) {
        $stmt = $Conn->prepare("SELECT COALESCE(SUM(r.qty), 0) AS qty, COALESCE(SUM(r.total), 0) AS total, COALESCE(SUM(r.ppn_rp), 0) AS ppn_rp
            FROM transaksi_retur tr JOIN transaksi_rincian r ON r.id_transaksi = tr.id_transaksi_retur WHERE tr.id_transaksi_rincian = ?");
        $stmt->bind_param("i", $id_transaksi_rincian);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return ['qty' => (float)$data['qty'], 'total' => (int)$data['total'], 'ppn_rp' => (int)$data['ppn_rp']];
    }

    // Menghitung nominal retur sebanding dengan QTY; retur yang menghabiskan QTY memakai seluruh sisa nominal
    // agar jumlah semua retur sama dengan penjualannya. Mengembalikan null jika QTY melebihi sisa yang dapat diretur.
    function HitungRetur($rincian, $sudah, $qty) {
        $sisa = round((float)$rincian['qty'] - $sudah['qty'], 2);
        $qty  = round((float)$qty, 2);
        if ($qty <= 0 || $qty > $sisa) {
            return null;
        }
        $hasil = [];
        foreach (['total', 'ppn_rp'] as $kolom) {
            $sisaNominal   = (int)$rincian[$kolom] - $sudah[$kolom];
            $hasil[$kolom] = $qty === $sisa ? $sisaNominal : min($sisaNominal, (int)round((int)$rincian[$kolom] * $qty / (float)$rincian['qty']));
        }
        $hasil['sub_total'] = max($hasil['total'], (int)round((float)$rincian['harga'] * $qty));
        $hasil['diskon_rp'] = $hasil['sub_total'] - $hasil['total'];
        $hasil['jumlah']    = $hasil['total'] + $hasil['ppn_rp'];
        return $hasil;
    }

    // Menghitung sisa piutang penjualan setelah pembayaran dan pemotongan oleh retur
    function SisaPiutang($Conn, $id_transaksi) {
        $stmt = $Conn->prepare("SELECT CAST(t.jumlah AS SIGNED) - CAST(t.pembayaran AS SIGNED) - COALESCE((SELECT SUM(tr.potong_piutang) FROM transaksi_retur tr WHERE tr.id_transaksi_referensi_retur = t.id_transaksi), 0) AS sisa
            FROM transaksi t WHERE t.id_transaksi = ?");
        $stmt->bind_param("i", $id_transaksi);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (int)($data['sisa'] ?? 0);
    }

    // Menghitung nilai yang dipotong dari piutang: oleh semua retur sebuah penjualan, atau oleh retur itu sendiri
    function PotongPiutang($Conn, $transaksi) {
        return (int)array_sum(array_column(AmbilReturTerkait($Conn, $transaksi), 'potong_piutang'));
    }

    // Penanda isi transaksi beserta rincian, PPN, pembayaran, dan returnya saat form dibuka
    // Dipakai juga oleh Pembelian, sehingga kategori transaksinya diperiksa oleh pemanggil.
    function VersiPenjualan($Conn, $id_transaksi) {
        $stmt = $Conn->prepare("SELECT tr.*, tp.tanggal_tempo, tp.tanggal_peringatan FROM transaksi tr LEFT JOIN transaksi_tempo tp ON tp.id_transaksi = tr.id_transaksi WHERE tr.id_transaksi = ?");
        $stmt->bind_param("i", $id_transaksi);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return empty($data) ? '' : md5(json_encode([$data, AmbilRincianPenjualan($Conn, $id_transaksi), AmbilPpn($Conn, $id_transaksi), AmbilPembayaranOperasional($Conn, $id_transaksi), AmbilReturTerkait($Conn, $data)], JSON_INVALID_UTF8_SUBSTITUTE));
    }

    // Mengunci kas, transaksi, barang, lalu batch, dan memastikan datanya masih sama dengan saat form dibuka.
    // Dipanggil sebelum pembacaan lain di dalam transaksi database agar semua angka yang dibaca sesudahnya terbaru.
    // $id_terkait mengunci transaksi kedua, yaitu penjualan asal saat menghapus retur.
    function KunciPenjualan($Conn, $id_transaksi, $daftarKas, $rincian = [], $id_terkait = 0) {
        $kas  = KunciKas($Conn, array_filter($daftarKas));
        $stmt = $Conn->prepare("SELECT id_transaksi FROM transaksi WHERE id_transaksi IN (?, ?) ORDER BY id_transaksi ASC FOR UPDATE");
        $stmt->bind_param("ii", $id_transaksi, $id_terkait);
        $stmt->execute();
        $stmt->get_result();
        $stmt->close();
        KunciBarisStok($Conn, 'barang', array_column($rincian, 'id_barang'));
        KunciBarisStok($Conn, 'barang_bacth', array_column($rincian, 'id_barang_bacth'));
        $versi = VersiPenjualan($Conn, $id_transaksi);
        if ($versi === '' || $versi !== ($_POST['versi'] ?? null)) {
            $Conn->rollback();
            PesanGagal('Data ini baru saja diubah atau dihapus pengguna lain. Tutup form lalu buka kembali.');
        }
        return $kas;
    }

    // Mengambil jumlah setiap kas yang dikunci: [id_kas => jumlah]
    function JumlahSetiapKas($Conn, $kas) {
        $jumlah = [];
        foreach (array_keys($kas) as $id_kas) {
            $jumlah[$id_kas] = JumlahKas($Conn, $id_kas);
        }
        return $jumlah;
    }

    // Meminta persetujuan jika kas berkurang sampai minus; dipanggil setelah perubahan ditulis dan sebelum commit
    function PeriksaKasBerkurang($Conn, $kas, $sebelum) {
        $sesudah = JumlahSetiapKas($Conn, $kas);
        MintaPersetujuanMinus($Conn, $kas, array_filter($sesudah, fn($jumlah, $id_kas) => $jumlah < 0 && $jumlah < $sebelum[$id_kas], ARRAY_FILTER_USE_BOTH));
    }

    // Membaca rincian dan QTY yang diretur lalu menghitung nilainya.
    // Mengembalikan [transaksi asal, rincian, hitungan]; hitungan memuat potongan piutang atau utang dan uang kembalinya.
    // Dipakai juga oleh Pembelian dengan kategori dan nama fungsi pengambil transaksinya.
    function AmbilInputRetur($Conn, $kategori = 'Penjualan', $ambil = 'AmbilPenjualan') {
        $rincian = AmbilDataWajib($Conn, 'transaksi_rincian', 'id_transaksi_rincian', 'Rincian ' . strtolower($kategori));
        $asal    = $ambil($Conn, (int)$rincian['id_transaksi']);
        if (empty($asal) || $asal['kategori_transaksi'] !== $kategori) {
            PesanGagal('Transaksi ' . strtolower($kategori) . ' tidak ditemukan.');
        }
        $qty = BacaDesimal($_POST['qty'] ?? null);
        if ($qty === null || $qty <= 0) {
            PesanGagal('QTY retur harus lebih dari 0 dengan maksimal 2 angka desimal.');
        }
        $sudah  = SudahDiretur($Conn, (int)$rincian['id_transaksi_rincian']);
        $hitung = HitungRetur($rincian, $sudah, $qty);
        if ($hitung === null) {
            PesanGagal('QTY retur melebihi yang dapat diretur, yaitu ' . FormatAngka(round((float)$rincian['qty'] - $sudah['qty'], 2)) . ' ' . $rincian['satuan'] . '.');
        }
        $hitung['qty']     = $qty;
        $hitung['potong']  = min($hitung['jumlah'], max(0, (int)$asal['selisih']));
        $hitung['kembali'] = $hitung['jumlah'] - $hitung['potong'];
        return [$asal, $rincian, $hitung];
    }

    // Mengambil retur dari ID yang dikirim beserta penghubung dan penjualan asalnya: [retur, penghubung, penjualan]
    function AmbilReturWajib($Conn) {
        $transaksi = AmbilPenjualanWajib($Conn);
        $retur     = AmbilBaris($Conn, 'transaksi_retur', 'id_transaksi_retur', (string)$transaksi['id_transaksi']);
        if ($transaksi['kategori_transaksi'] !== 'Retur Penjualan' || empty($retur)) {
            PesanGagal('Retur penjualan tidak ditemukan.');
        }
        return [$transaksi, $retur, AmbilPenjualan($Conn, (int)$retur['id_transaksi_referensi_retur'])];
    }

    // Menghentikan proses jika transaksi tidak dapat dihapus sebagai penjualan
    function PeriksaHapusPenjualan($Conn, $transaksi) {
        if ($transaksi['kategori_transaksi'] !== 'Penjualan') {
            PesanGagal('Retur penjualan tidak dapat dihapus melalui menu ini.');
        }
        if (!empty(AmbilReturTerkait($Conn, $transaksi))) {
            PesanGagal('Penjualan ini sudah memiliki retur sehingga tidak dapat dihapus. Hapus returnya terlebih dahulu.');
        }
    }

    // Menghentikan proses jika pembeli umum menjadi berpiutang; piutang hanya untuk member
    function PeriksaPiutangUmum($transaksi, $sisa) {
        if ($sisa > 0 && $transaksi['kategori_transaksi'] === 'Penjualan' && trim((string)$transaksi['nama_anggota']) === '') {
            PesanGagal('Pembeli umum harus lunas, sehingga pembayarannya tidak dapat dihapus atau dikurangi. Gunakan menu Edit atau Hapus pada transaksinya.');
        }
    }

    // Menulis ulang jumlah terbayar, sisa, dan status penjualan atau retur dari seluruh pembayarannya
    function PerbaruiStatusPenjualan($Conn, $transaksi, $tempo, $id_akses, $nama_akses) {
        PerbaruiStatusOperasional($Conn, $transaksi, $tempo, $id_akses, $nama_akses, PotongPiutang($Conn, $transaksi), $transaksi['kategori_transaksi'] === 'Penjualan' ? 'Piutang' : 'Utang');
    }

    // Menyusun teks jumlah kas dengan penanda jika menjadi minus
    function LabelKasSesudah($jumlah) {
        return TampilJumlahKas($jumlah) . ($jumlah < 0 ? ' <span class="badge bg-danger">Minus</span>' : '');
    }
?>
