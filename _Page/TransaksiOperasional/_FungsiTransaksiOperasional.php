<?php
    // Berkas pendukung: fungsi khusus fitur Transaksi Operasional.
    // Dimuat setelah ../Akses/_ValidasiRequest.php karena memakai Esc() dan PesanGagal().
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    include_once __DIR__ . "/../Barang/_FungsiBarang.php";
    include_once __DIR__ . "/../Kas/_FungsiKas.php";
    include_once __DIR__ . "/../Kas/_FungsiTransaksi.php";

    // Jumlah rincian maksimal pada satu transaksi
    const MAKSIMAL_RINCIAN = 100;

    // Satu baris per transaksi biaya operasional beserta tanggal temponya
    const SUMBER_OPERASIONAL = "(SELECT tr.*, tp.tanggal_tempo, tp.tanggal_peringatan
        FROM transaksi tr
        LEFT JOIN transaksi_tempo tp ON tp.id_transaksi = tr.id_transaksi
        WHERE tr.kategori_transaksi = 'Biaya Operasional')";

    // Kolom yang dicari dan kolom tambahan yang boleh dipakai untuk mengurutkan
    const CARI_OPERASIONAL   = ['kode_transaksi', 'nama_biaya_operasional', 'nama_supplier'];
    const URUTAN_OPERASIONAL = ['datetime_transaksi', 'jumlah', 'selisih', 'tanggal_tempo'];

    // Pilihan status pada filter
    const STATUS_OPERASIONAL = ['Lunas' => 'Lunas', 'Utang' => 'Utang', 'Mendekati' => 'Utang mendekati tempo', 'Lewat' => 'Utang lewat tempo'];

    // Mengambil satu transaksi; null jika tidak ditemukan
    function AmbilOperasional($Conn, $id) {
        $stmt = $Conn->prepare("SELECT t.* FROM " . SUMBER_OPERASIONAL . " t WHERE t.id_transaksi = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $data;
    }

    // Mengambil transaksi dari ID yang dikirim form, proses berhenti jika tidak ditemukan
    function AmbilOperasionalWajib($Conn) {
        $data = AmbilOperasional($Conn, is_string($_POST['id_transaksi'] ?? null) ? (int)$_POST['id_transaksi'] : 0);
        if (empty($data)) {
            PesanGagal('Transaksi operasional tidak ditemukan.');
        }
        return $data;
    }

    // Menyusun syarat dari filter jenis biaya, status, dan tanggal.
    // Tanggal lokal pengguna diubah menjadi rentang UTC; tanggal tempo tidak memiliki jam sehingga dibandingkan langsung.
    function SyaratOperasional($Conn) {
        $syarat = [];
        $id     = is_string($_POST['id_biaya_operasional'] ?? null) ? (int)$_POST['id_biaya_operasional'] : 0;
        if ($id > 0) {
            $syarat[] = "t.id_biaya_operasional = {$id}";
        }
        $hariIni = WaktuLokal('Y-m-d');
        $status  = [
            'Lunas'     => "t.status = 'Lunas'",
            'Utang'     => "t.status = 'Utang'",
            'Mendekati' => "t.status = 'Utang' AND t.tanggal_peringatan <= '{$hariIni}' AND t.tanggal_tempo >= '{$hariIni}'",
            'Lewat'     => "t.status = 'Utang' AND t.tanggal_tempo < '{$hariIni}'"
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

    // Menyusun lanjutan query export sesuai filter tabel tanpa batas halaman; $gabung menambahkan tabel lain sebelum syarat
    function QueryExportOperasional($Conn, $gabung = '') {
        $syarat  = array_filter([SyaratOperasional($Conn)]);
        $keyword = is_string($_POST['keyword'] ?? null) ? trim($_POST['keyword']) : '';
        if ($keyword !== '') {
            $cari     = $Conn->real_escape_string(addcslashes($keyword, '%_\\'));
            $syarat[] = '(' . implode(' OR ', array_map(fn($kolom) => "t.{$kolom} LIKE '%{$cari}%'", CARI_OPERASIONAL)) . ')';
        }
        $urutan = in_array($_POST['OrderBy'] ?? '', array_merge(CARI_OPERASIONAL, URUTAN_OPERASIONAL), true) ? $_POST['OrderBy'] : 'id_transaksi';
        $arah   = ($_POST['ShortBy'] ?? '') === 'ASC' ? 'ASC' : 'DESC';
        return 'FROM ' . SUMBER_OPERASIONAL . " t {$gabung} " . ($syarat ? 'WHERE ' . implode(' AND ', $syarat) : '') . " ORDER BY t.{$urutan} {$arah}, t.id_transaksi DESC";
    }

    // Menampilkan status sebagai badge; utang diberi penanda jika mendekati atau melewati tempo
    function LabelStatusOperasional($data) {
        if ($data['status'] === 'Lunas') {
            return '<span class="badge bg-success">Lunas</span>';
        }
        $html    = '<span class="badge bg-danger">' . Esc($data['status']) . '</span>';
        $hariIni = WaktuLokal('Y-m-d');
        if (!empty($data['tanggal_tempo']) && $data['tanggal_tempo'] < $hariIni) {
            $html .= ' <span class="badge bg-dark">Lewat Tempo</span>';
        } elseif (!empty($data['tanggal_peringatan']) && $data['tanggal_peringatan'] <= $hariIni) {
            $html .= ' <span class="badge bg-warning text-dark">Mendekati Tempo</span>';
        }
        return $html;
    }

    // Membaca dan menghitung ulang rincian dari form; harga dikali qty dibulatkan ke rupiah terdekat
    function AmbilInputRincian() {
        $kiriman = $_POST['rincian'] ?? null;
        if (!is_array($kiriman) || empty($kiriman)) {
            PesanGagal('Tambahkan minimal satu rincian transaksi.');
        }
        if (count($kiriman) > MAKSIMAL_RINCIAN) {
            PesanGagal('Rincian maksimal ' . MAKSIMAL_RINCIAN . ' baris dalam satu transaksi.');
        }
        $daftar = [];
        foreach (array_values($kiriman) as $i => $baris) {
            $awalan = 'Rincian ke-' . ($i + 1) . ': ';
            $nama   = is_array($baris) && is_string($baris['rincian'] ?? null) ? trim($baris['rincian']) : '';
            if ($nama === '' || mb_strlen($nama, 'UTF-8') > 255) {
                PesanGagal($awalan . 'keterangan harus terdiri dari 1 sampai 255 karakter.');
            }
            $harga = BacaRupiah($baris['harga'] ?? null);
            if ($harga === null || $harga < 1) {
                PesanGagal($awalan . 'harga harus berupa angka bulat lebih dari 0 dan maksimal 13 digit.');
            }
            $qty = BacaDesimal($baris['qty'] ?? null);
            if ($qty === null || $qty <= 0) {
                PesanGagal($awalan . 'qty harus lebih dari 0 dengan maksimal 2 angka desimal.');
            }
            if ($harga * $qty > BATAS_ANGKA_BARANG) {
                PesanGagal($awalan . 'subtotal melebihi 13 digit.');
            }
            // Qty dihitung dalam perseratus agar hasil pembulatan sama dengan yang tampil pada form
            $subtotal = intdiv((int)$harga * (int)round($qty * 100) + 50, 100);
            $diskon   = trim((string)(is_string($baris['diskon'] ?? null) ? $baris['diskon'] : '')) === '' ? 0.0 : BacaRupiah($baris['diskon']);
            if ($diskon === null || $diskon > $subtotal) {
                PesanGagal($awalan . 'diskon harus berupa angka bulat dan tidak melebihi subtotal.');
            }
            $daftar[] = ['rincian' => $nama, 'harga' => (int)$harga, 'qty' => $qty, 'subtotal' => $subtotal, 'diskon' => (int)$diskon, 'total' => $subtotal - (int)$diskon];
        }
        return $daftar;
    }

    // Membaca tanggal dan jam dari form menjadi UTC; tidak boleh melebihi waktu sekarang
    function AmbilInputWaktu($kunci, $label) {
        $teks  = $_POST[$kunci] ?? null;
        $waktu = is_string($teks) && preg_match('/^20\d{2}-\d{2}-\d{2}T([01]\d|2[0-3]):[0-5]\d$/D', $teks) ? LokalKeUtc(str_replace('T', ' ', $teks) . ':00') : '';
        if ($waktu === '') {
            PesanGagal($label . ' tidak valid.');
        }
        if ($waktu > WaktuUtc()) {
            PesanGagal($label . ' tidak boleh melebihi waktu sekarang.');
        }
        return $waktu;
    }

    // Membaca tanggal tempo dan peringatan; $waktuTransaksi dalam UTC
    function AmbilInputTempo($waktuTransaksi) {
        $tempo      = BacaTanggal($_POST['tanggal_tempo'] ?? null);
        $peringatan = BacaTanggal($_POST['tanggal_peringatan'] ?? null);
        if ($tempo === null || $peringatan === null) {
            PesanGagal('Pembayaran kurang dari total. Isi tanggal tempo dan tanggal peringatan.');
        }
        if ($tempo < UtcKeLokal($waktuTransaksi, 'Y-m-d')) {
            PesanGagal('Tanggal tempo tidak boleh sebelum tanggal transaksi.');
        }
        if ($peringatan > $tempo) {
            PesanGagal('Tanggal peringatan tidak boleh melewati tanggal tempo.');
        }
        return ['tempo' => $tempo, 'peringatan' => $peringatan];
    }

    // Membaca dan memeriksa seluruh form transaksi; jumlah kas diperiksa terpisah setelah data kas dikunci.
    // $lama dan $bayarLama hanya diisi pada proses edit: transaksi sebelum diubah dan seluruh pembayarannya.
    function AmbilInputOperasional($Conn, $lama = null, $bayarLama = []) {
        $id    = fn($kunci) => is_string($_POST[$kunci] ?? null) ? (int)$_POST[$kunci] : 0;
        $input = ['id_biaya' => $id('id_biaya_operasional'), 'id_supplier' => $id('id_supplier')];

        // Nilai 0 berarti mempertahankan nama biaya atau supplier yang datanya sudah dihapus
        $input['biaya_tetap']    = $lama !== null && empty($lama['id_biaya_operasional']) && ($_POST['id_biaya_operasional'] ?? '') === '0';
        $input['supplier_tetap'] = $lama !== null && empty($lama['id_supplier']) && ($_POST['id_supplier'] ?? '') === '0';
        if ($input['id_biaya'] <= 0 && !$input['biaya_tetap']) {
            PesanGagal('Jenis biaya operasional belum dipilih.');
        }
        $input['waktu']   = AmbilInputWaktu('datetime_transaksi', 'Tanggal dan jam transaksi');
        $input['rincian'] = AmbilInputRincian();
        $input['total']   = array_sum(array_column($input['rincian'], 'total'));
        if ($input['total'] < 1 || $input['total'] > BATAS_ANGKA_BARANG) {
            PesanGagal('Total transaksi harus lebih dari 0 dan maksimal 13 digit.');
        }
        $input['keterangan'] = is_string($_POST['keterangan'] ?? null) ? trim(str_replace("\r\n", "\n", $_POST['keterangan'])) : '';
        if (mb_strlen($input['keterangan'], 'UTF-8') > 255) {
            PesanGagal('Keterangan maksimal 255 karakter.');
        }
        $input['keterangan'] = $input['keterangan'] === '' ? null : $input['keterangan'];

        // Transaksi dengan beberapa pembayaran: pembayarannya hanya diubah melalui modal Pembayaran
        if (count($bayarLama) > 1) {
            $terbayar = (int)array_sum(array_column($bayarLama, 'nominal'));
            if ($input['total'] < $terbayar) {
                PesanGagal('Total transaksi tidak boleh kurang dari jumlah yang sudah dibayar, yaitu ' . TampilJumlahKas($terbayar) . '. Kurangi pembayarannya terlebih dahulu melalui menu Pembayaran.');
            }
            return SusunTagihan($input, $terbayar);
        }

        // Uang dibayar boleh kosong atau 0, artinya seluruhnya menjadi utang
        $cash = trim(is_string($_POST['cash'] ?? null) ? $_POST['cash'] : '') === '' ? 0.0 : BacaRupiah($_POST['cash']);
        if ($cash === null) {
            PesanGagal('Uang dibayar harus berupa angka bulat dan maksimal 13 digit.');
        }
        $input['metode'] = null;
        $input['id_kas'] = 0;
        $input           = SusunTagihan($input, (int)$cash);
        if ($input['bayar'] > 0) {
            $input['metode'] = $_POST['metode'] ?? '';
            if (!in_array($input['metode'], DaftarMetode($Conn), true)) {
                PesanGagal('Metode pembayaran belum dipilih.');
            }
            $input['id_kas'] = $id('id_kas');
            if ($input['id_kas'] <= 0) {
                PesanGagal('Kas yang digunakan belum dipilih.');
            }
        }
        return $input;
    }

    // Menghitung jumlah dibayar, kembalian, sisa, status, dan tempo dari uang yang diserahkan
    function SusunTagihan($input, $cash) {
        $input['cash']      = $cash;
        $input['bayar']     = min($cash, $input['total']);
        $input['kembalian'] = $cash - $input['bayar'];
        $input['selisih']   = $input['total'] - $input['bayar'];
        $input['status']    = $input['selisih'] > 0 ? 'Utang' : 'Lunas';
        $input['tempo']     = $input['selisih'] > 0 ? AmbilInputTempo($input['waktu']) : null;
        return $input;
    }

    // Mengambil biaya dan supplier terbaru di dalam transaksi database.
    // Mengembalikan [id biaya, nama biaya, id supplier, nama supplier].
    function AmbilBiayaSupplier($Conn, $input, $lama = null) {
        $id_biaya    = $input['biaya_tetap'] ? null : $input['id_biaya'];
        $id_supplier = $input['id_supplier'] > 0 ? $input['id_supplier'] : null;
        $biaya       = $id_biaya === null ? $lama['nama_biaya_operasional'] : AmbilNamaTerkunci($Conn, 'biaya_operasional', 'id_biaya_operasional', 'nama_biaya_operasional', $id_biaya, 'Biaya operasional');
        $supplier    = $input['supplier_tetap'] ? $lama['nama_supplier'] : null;
        if ($id_supplier !== null) {
            $supplier = AmbilNamaTerkunci($Conn, 'supplier', 'id_supplier', 'nama_supplier', $id_supplier, 'Supplier');
        }
        return [$id_biaya, $biaya, $id_supplier, $supplier];
    }

    // Mengambil nama terakhir dari data yang dipilih dan menahannya sampai transaksi selesai disimpan
    function AmbilNamaTerkunci($Conn, $tabel, $kolomId, $kolomNama, $id, $label) {
        $stmt = $Conn->prepare("SELECT `{$kolomNama}` AS nama FROM `{$tabel}` WHERE `{$kolomId}` = ? LOCK IN SHARE MODE");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (empty($data)) {
            $Conn->rollback();
            PesanGagal($label . ' tidak ditemukan. Muat ulang form dan coba kembali.');
        }
        return $data['nama'];
    }

    // Menyimpan rincian; dijalankan di dalam transaksi database oleh pemanggil
    function SimpanRincianOperasional($Conn, $id_transaksi, $daftar) {
        $stmt = $Conn->prepare("INSERT INTO transaksi_rincian_operasional (id_transaksi, rincian, harga, qty, subtotal, diskon, total) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($daftar as $baris) {
            $qty = number_format($baris['qty'], 2, '.', '');
            $stmt->bind_param("isisiii", $id_transaksi, $baris['rincian'], $baris['harga'], $qty, $baris['subtotal'], $baris['diskon'], $baris['total']);
            $stmt->execute();
        }
        $stmt->close();
    }

    // Menyimpan satu pembayaran beserta uang keluar dari kas; dijalankan di dalam transaksi database oleh pemanggil
    function CatatPembayaranOperasional($Conn, $id_transaksi, $bayar, $id_akses, $nama_akses) {
        $now  = WaktuUtc();
        $stmt = $Conn->prepare("INSERT INTO transaksi_pembayaran (id_transaksi, datetime_pembayaran, metode, nominal, CreateAt, CreatById, CreatByName) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issisis", $id_transaksi, $bayar['waktu'], $bayar['metode'], $bayar['nominal'], $now, $id_akses, $nama_akses);
        $stmt->execute();
        $id_pembayaran = $Conn->insert_id;
        $stmt->close();
        CatatKasOperasional($Conn, $id_transaksi, $id_pembayaran, $bayar);
    }

    // Memperbarui satu pembayaran; catatan kas disusun ulang karena kasnya dapat berganti
    function UbahPembayaranOperasional($Conn, $id_transaksi, $id_pembayaran, $bayar, $id_akses, $nama_akses) {
        $now  = WaktuUtc();
        $stmt = $Conn->prepare("UPDATE transaksi_pembayaran SET datetime_pembayaran = ?, metode = ?, nominal = ?, UpdateAt = ?, UpdateById = ?, UpdateByName = ? WHERE id_transaksi_pembayaran = ?");
        $stmt->bind_param("ssisisi", $bayar['waktu'], $bayar['metode'], $bayar['nominal'], $now, $id_akses, $nama_akses, $id_pembayaran);
        $stmt->execute();
        $stmt->close();
        $stmt = $Conn->prepare("DELETE FROM transaksi_kas WHERE id_transaksi_pembayaran = ?");
        $stmt->bind_param("i", $id_pembayaran);
        $stmt->execute();
        $stmt->close();
        CatatKasOperasional($Conn, $id_transaksi, $id_pembayaran, $bayar);
    }

    // Menghapus satu pembayaran; catatan kasnya ikut terhapus melalui relasi database
    function HapusPembayaranOperasional($Conn, $id_pembayaran) {
        $stmt = $Conn->prepare("DELETE FROM transaksi_pembayaran WHERE id_transaksi_pembayaran = ?");
        $stmt->bind_param("i", $id_pembayaran);
        $stmt->execute();
        $stmt->close();
    }

    // Menentukan waktu pembayaran setelah tanggal transaksi diedit.
    // Pembayaran yang dicatat bersamaan dengan transaksi ikut berpindah; lainnya tetap dan tidak boleh mendahului transaksi.
    function WaktuBayarBaru($bayar, $waktuLama, $waktuBaru) {
        if ($bayar['datetime_pembayaran'] === $waktuLama) {
            return $waktuBaru;
        }
        if ($bayar['datetime_pembayaran'] < $waktuBaru) {
            PesanGagal('Tanggal transaksi tidak boleh melewati tanggal pembayaran ' . UtcKeLokal($bayar['datetime_pembayaran'], 'd/m/Y H:i T') . '. Ubah tanggal pembayarannya terlebih dahulu melalui menu Pembayaran.');
        }
        return $bayar['datetime_pembayaran'];
    }

    // Mencatat uang dari satu pembayaran pada kas; arah Keluar, kecuali pemanggil mengisi $bayar['arah'] dengan Masuk
    function CatatKasOperasional($Conn, $id_transaksi, $id_pembayaran, $bayar) {
        $arah = $bayar['arah'] ?? 'Keluar';
        $stmt = $Conn->prepare("INSERT INTO transaksi_kas (id_transaksi, id_transaksi_pembayaran, id_kas, arah_kas, nominal, keterangan) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iiisis", $id_transaksi, $id_pembayaran, $bayar['id_kas'], $arah, $bayar['nominal'], $bayar['keterangan']);
        $stmt->execute();
        $stmt->close();
    }

    // Mengambil seluruh rincian milik satu transaksi
    function AmbilRincianOperasional($Conn, $id_transaksi) {
        $stmt = $Conn->prepare("SELECT * FROM transaksi_rincian_operasional WHERE id_transaksi = ? ORDER BY id_transaksi_rincian_operasional ASC");
        $stmt->bind_param("i", $id_transaksi);
        $stmt->execute();
        $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $daftar;
    }

    // Mengambil seluruh pembayaran beserta kas yang dipakai
    function AmbilPembayaranOperasional($Conn, $id_transaksi) {
        $stmt = $Conn->prepare("SELECT p.*, tk.id_kas, k.nama_kas FROM transaksi_pembayaran p
            LEFT JOIN transaksi_kas tk ON tk.id_transaksi_pembayaran = p.id_transaksi_pembayaran
            LEFT JOIN kas k ON k.id_kas = tk.id_kas
            WHERE p.id_transaksi = ? ORDER BY p.datetime_pembayaran ASC, p.id_transaksi_pembayaran ASC");
        $stmt->bind_param("i", $id_transaksi);
        $stmt->execute();
        $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $daftar;
    }

    // Mengambil satu pembayaran dari ID yang dikirim form beserta transaksinya, proses berhenti jika tidak ditemukan.
    // Mengembalikan [transaksi, pembayaran]. $ambil adalah fungsi pengambil transaksi milik fitur pemanggil.
    function AmbilPembayaranWajib($Conn, $ambil = 'AmbilOperasional') {
        $id   = is_string($_POST['id_transaksi_pembayaran'] ?? null) ? (int)$_POST['id_transaksi_pembayaran'] : 0;
        $stmt = $Conn->prepare("SELECT id_transaksi FROM transaksi_pembayaran WHERE id_transaksi_pembayaran = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $id_transaksi = (int)($stmt->get_result()->fetch_assoc()['id_transaksi'] ?? 0);
        $stmt->close();
        // Pembayaran milik fitur lain tidak dapat dibuka dari fitur pemanggil
        $transaksi = $ambil($Conn, $id_transaksi);
        $bayar     = empty($transaksi) ? [] : array_column(AmbilPembayaranOperasional($Conn, $id_transaksi), null, 'id_transaksi_pembayaran');
        if (!isset($bayar[$id])) {
            PesanGagal('Data pembayaran tidak ditemukan. Mungkin sudah dihapus pengguna lain.');
        }
        return [$transaksi, $bayar[$id]];
    }

    // Penanda isi transaksi beserta rincian dan pembayarannya saat form dibuka
    function VersiOperasional($Conn, $id_transaksi) {
        $data = AmbilOperasional($Conn, $id_transaksi);
        return empty($data) ? '' : md5(json_encode([$data, AmbilRincianOperasional($Conn, $id_transaksi), AmbilPembayaranOperasional($Conn, $id_transaksi)], JSON_INVALID_UTF8_SUBSTITUTE));
    }

    // Mengunci kas lalu transaksi, dan memastikan datanya masih sama dengan saat form dibuka.
    // Harus dipanggil tepat setelah begin_transaction; mengembalikan data kas yang dikunci.
    function KunciOperasional($Conn, $id_transaksi, $daftarKas) {
        $kas  = KunciKas($Conn, array_filter($daftarKas));
        $stmt = $Conn->prepare("SELECT id_transaksi FROM transaksi WHERE id_transaksi = ? FOR UPDATE");
        $stmt->bind_param("i", $id_transaksi);
        $stmt->execute();
        $stmt->get_result();
        $stmt->close();
        $versi = VersiOperasional($Conn, $id_transaksi);
        if ($versi === '' || $versi !== ($_POST['versi'] ?? null)) {
            $Conn->rollback();
            PesanGagal('Data ini baru saja diubah atau dihapus pengguna lain. Tutup form lalu buka kembali.');
        }
        return $kas;
    }

    // Membaca dan memeriksa form pembayaran; $maksimal adalah sisa utang yang masih boleh dibayar
    function AmbilInputPembayaran($Conn, $transaksi, $maksimal) {
        $waktu = AmbilInputWaktu('datetime_pembayaran', 'Tanggal dan jam pembayaran');
        // Form tidak memuat detik; pembayaran pada menit yang sama dianggap bersamaan dengan transaksinya
        if (substr($waktu, 0, 16) === substr($transaksi['datetime_transaksi'], 0, 16)) {
            $waktu = $transaksi['datetime_transaksi'];
        }
        if ($waktu < $transaksi['datetime_transaksi']) {
            PesanGagal('Tanggal dan jam pembayaran tidak boleh sebelum tanggal transaksi.');
        }
        $nominal = BacaRupiah($_POST['nominal'] ?? null);
        if ($nominal === null || $nominal < 1) {
            PesanGagal('Nominal harus berupa angka bulat lebih dari 0 dan maksimal 13 digit.');
        }
        if ($nominal > $maksimal) {
            PesanGagal('Nominal melebihi sisa ' . ($transaksi['kategori_transaksi'] === 'Penjualan' ? 'piutang ' : 'utang ') . TampilJumlahKas($maksimal) . '.');
        }
        $metode = $_POST['metode'] ?? '';
        if (!in_array($metode, DaftarMetode($Conn), true)) {
            PesanGagal('Metode pembayaran belum dipilih.');
        }
        $id_kas = is_string($_POST['id_kas'] ?? null) ? (int)$_POST['id_kas'] : 0;
        if ($id_kas <= 0) {
            PesanGagal('Kas yang digunakan belum dipilih.');
        }
        return ['waktu' => $waktu, 'nominal' => (int)$nominal, 'metode' => $metode, 'id_kas' => $id_kas, 'keterangan' => $transaksi['keterangan'], 'tempo' => InputTempoBaru($transaksi, $maksimal - $nominal)];
    }

    // Tanggal tempo hanya diminta jika transaksi masih atau kembali menjadi utang dan belum memiliki tempo
    function InputTempoBaru($transaksi, $sisa) {
        return $sisa > 0 && empty($transaksi['tanggal_tempo']) ? AmbilInputTempo($transaksi['datetime_transaksi']) : null;
    }

    // Menyimpan atau mengganti tanggal tempo; dijalankan di dalam transaksi database oleh pemanggil
    function SimpanTempoOperasional($Conn, $id_transaksi, $tempo) {
        $stmt = $Conn->prepare("INSERT INTO transaksi_tempo (id_transaksi, tanggal_tempo, tanggal_peringatan) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE tanggal_tempo = VALUES(tanggal_tempo), tanggal_peringatan = VALUES(tanggal_peringatan)");
        $stmt->bind_param("iss", $id_transaksi, $tempo['tempo'], $tempo['peringatan']);
        $stmt->execute();
        $stmt->close();
    }

    // Menghitung ulang jumlah terbayar, sisa, dan status dari seluruh pembayaran.
    // Uang diserahkan dan kembalian disesuaikan hanya jika jumlah terbayarnya berubah.
    // Penjualan dan retur mengisi $potong (nilai yang dipotong dari piutang) dan status selama belum lunas.
    function PerbaruiStatusOperasional($Conn, $transaksi, $tempo, $id_akses, $nama_akses, $potong = 0, $belumLunas = 'Utang') {
        $id_transaksi = (int)$transaksi['id_transaksi'];
        $terbayar     = (int)array_sum(array_column(AmbilPembayaranOperasional($Conn, $id_transaksi), 'nominal'));
        $sisa         = (int)$transaksi['jumlah'] - $potong - $terbayar;
        $status       = $sisa > 0 ? $belumLunas : 'Lunas';
        $tetap        = $terbayar === (int)$transaksi['pembayaran'];
        $cash         = $tetap ? (int)$transaksi['cash'] : $terbayar;
        $kembalian    = $tetap ? (int)$transaksi['kembalian'] : 0;
        $now          = WaktuUtc();
        $stmt = $Conn->prepare("UPDATE transaksi SET pembayaran = ?, selisih = ?, cash = ?, kembalian = ?, status = ?, UpdateById = ?, UpdateByName = ?, UpdateAt = ? WHERE id_transaksi = ?");
        $stmt->bind_param("iiiisissi", $terbayar, $sisa, $cash, $kembalian, $status, $id_akses, $nama_akses, $now, $id_transaksi);
        $stmt->execute();
        $stmt->close();
        if ($tempo !== null) {
            SimpanTempoOperasional($Conn, $id_transaksi, $tempo);
        }
    }

    // Memastikan kas yang dipilih masih ada dan jumlahnya cukup.
    // $dikembalikan adalah nominal lama dari kas yang sama; $kecualiTransaksi mengabaikan transaksi yang sedang diedit.
    function PeriksaKasPembayaran($Conn, $kas, $id_kas, $nominal, $dikembalikan = 0, $kecualiTransaksi = 0) {
        if (!isset($kas[$id_kas])) {
            $Conn->rollback();
            PesanGagal('Kas yang dipilih tidak ditemukan. Muat ulang form dan coba kembali.');
        }
        PeriksaKasCukup($Conn, $kas[$id_kas]['nama_kas'], JumlahKas($Conn, $id_kas, $kecualiTransaksi) + $dikembalikan, $nominal);
    }
?>
