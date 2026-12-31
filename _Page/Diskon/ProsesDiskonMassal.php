<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Tambah Diskon';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiDiskon.php";

    // Ambil barang dari pilihan pengguna atau dari satu kategori; hasilnya [id_barang => label]
    $DaftarBarang = [];
    $sumber       = $_POST['sumber'] ?? '';
    if ($sumber === 'kategori') {
        $kategori = AmbilTeks('kategori_barang', 'Kategori barang', 100, 1, '<>');
        $stmt     = $Conn->prepare("SELECT id_barang, kode_barang, nama_barang FROM barang WHERE kategori_barang = ?");
        $stmt->bind_param("s", $kategori);
        $stmt->execute();
        foreach ($stmt->get_result() as $barang) {
            $DaftarBarang[(int)$barang['id_barang']] = $barang['kode_barang'] . ' - ' . $barang['nama_barang'];
        }
        $stmt->close();
        if (!$DaftarBarang) {
            PesanGagal('Tidak ada barang pada kategori tersebut.');
        }
    } elseif ($sumber === 'barang') {
        $pilihan = is_array($_POST['barang'] ?? null) ? $_POST['barang'] : [];
        if (!$pilihan || count($pilihan) > MAKSIMAL_BARANG_DISKON) {
            PesanGagal('Pilih 1 sampai ' . MAKSIMAL_BARANG_DISKON . ' barang.');
        }
        foreach ($pilihan as $id_barang) {
            $barang = is_string($id_barang) ? AmbilBaris($Conn, 'barang', 'id_barang', $id_barang) : null;
            if (empty($barang)) {
                PesanGagal('Salah satu barang tidak ditemukan. Muat ulang form dan pilih kembali.');
            }
            $DaftarBarang[(int)$barang['id_barang']] = $barang['kode_barang'] . ' - ' . $barang['nama_barang'];
        }
    } else {
        PesanGagal('Pilihan barang tidak valid.');
    }
    include "_InputDiskon.php";

    // Simpan semua barang dalam satu transaksi; barang yang periodenya bertumpuk dilewati
    try {
        $Dilewati = SimpanDiskon($Conn, 0, array_keys($DaftarBarang), $persen, $member, $datetime_start, $datetime_end);
    } catch (Throwable $e) {
        PesanErrorServer('Diskon massal', $e);
    }
    $JumlahSimpan = count($DaftarBarang) - count($Dilewati);
    if ($JumlahSimpan > 0) {
        addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Diskon', 'Input Diskon Massal');
        echo '<div class="alert alert-success" role="alert"><small>Diskon berhasil ditambahkan pada ' . number_format($JumlahSimpan, 0, ',', '.') . ' barang.</small></div>';
    } else {
        echo '<div class="alert alert-danger" role="alert"><small>Tidak ada diskon yang ditambahkan.</small></div>';
    }

    // Tampilkan barang yang dilewati, maksimal 100 nama
    if ($Dilewati) {
        echo '<div class="alert alert-warning mb-0"><small><b>' . number_format(count($Dilewati), 0, ',', '.') . ' barang dilewati karena periodenya bertumpuk dengan diskon lain untuk sasaran yang sama:</b></small><ul class="mb-0 mt-2 ps-3">';
        foreach (array_slice($Dilewati, 0, 100) as $id_barang) {
            echo '<li><small>' . Esc($DaftarBarang[$id_barang]) . '</small></li>';
        }
        echo count($Dilewati) > 100 ? '<li><small>dan ' . number_format(count($Dilewati) - 100, 0, ',', '.') . ' barang lainnya</small></li>' : '';
        echo '</ul></div>';
    }
?>
