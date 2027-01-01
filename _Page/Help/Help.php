<?php
    // Halaman Bantuan terbuka untuk semua pengguna yang sudah login, tanpa izin khusus
    if (empty($SessionIdAkses) || !function_exists('IjinAksesSaya')) {
        http_response_code(404);
        exit;
    }
    include_once "_Page/Akses/_FungsiAkses.php";
    include_once "_Page/Dokumentasi/_FungsiDokumentasi.php";

    // Kategori dan nomor halaman ikut dibawa ke halaman detail agar tombol kembali membuka daftar yang sama
    $kategoriAktif = is_string($_GET['kategori'] ?? null) ? $_GET['kategori'] : '';
    $halaman       = is_string($_GET['halaman'] ?? null) ? max(1, (int)$_GET['halaman']) : 1;

    // Menyusun alamat halaman utama atau detail (jika ID diisi) dengan kategori dan nomor halaman
    $alamat = function ($kategori, $nomor = 1, $id = '') {
        $parameter = ['Page' => 'Help'];
        if ($id !== '') {
            $parameter['id'] = $id;
        }
        if ($kategori !== '') {
            $parameter['kategori'] = $kategori;
        }
        if ($nomor > 1) {
            $parameter['halaman'] = $nomor;
        }
        return Esc('index.php?' . http_build_query($parameter));
    };

    // Halaman detail dibuka dengan ID dokumentasi
    if (!empty($_GET['id']) && is_string($_GET['id'])) {
        include "_Page/Help/_DetailHelp.php";
        return;
    }

    // Hitung jumlah dokumentasi pada setiap kategori
    $daftar         = BacaDokumentasi();
    $jumlahSemua    = count($daftar);
    $jumlahKategori = array_count_values(array_column($daftar, 'Kategori'));
    uksort($jumlahKategori, fn($a, $b) => strnatcasecmp((string)$a, (string)$b));

    // Saring sesuai kategori yang dipilih lalu urutkan dari yang terbaru
    if ($kategoriAktif !== '') {
        $daftar = array_filter($daftar, fn($data) => $data['Kategori'] === $kategoriAktif);
    }
    usort($daftar, fn($a, $b) => strcmp($b['CreateAt'], $a['CreateAt']) ?: strcmp($b['id'], $a['id']));

    // Tentukan halaman aktif
    $batas      = 9;
    $JmlHalaman = max(1, (int)ceil(count($daftar) / $batas));
    $halaman    = min($JmlHalaman, $halaman);
    $daftar     = array_slice($daftar, ($halaman - 1) * $batas, $batas);

    // Menampilkan label kategori; label yang dipilih diberi warna berbeda
    $label = function ($kategori, $nama, $jumlah) use ($alamat, $kategoriAktif) {
        $aktif = $kategori === $kategoriAktif;
        echo '<a href="' . $alamat($kategori) . '" class="badge rounded-pill fs-6 fw-normal text-wrap ' . ($aktif ? 'text-bg-primary' : 'text-bg-light border') . '"' . ($aktif ? ' aria-current="true"' : '') . '>' . Esc($nama) . ' (' . $jumlah . ')</a>';
    };
?>
    <div class="pagetitle">
        <h1>
            <a href="index.php?Page=Help">
                <i class="bi bi-question-circle"></i> Bantuan
            </a>
        </h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Bantuan</li>
            </ol>
        </nav>
    </div>
    <section class="section dashboard">
        <!-- Label kategori -->
        <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Kategori bantuan">
            <?php
                $label('', 'Semua', $jumlahSemua);
                foreach ($jumlahKategori as $kategori => $jumlah) {
                    $label((string)$kategori, $kategori, $jumlah);
                }
            ?>
        </nav>

        <!-- Daftar dokumentasi -->
        <div class="row">
            <?php
                if (empty($daftar)) {
                    echo '<div class="col-12"><p class="text-center text-danger">Tidak Ada Bantuan Yang Dapat Ditampilkan</p></div>';
                }
                foreach ($daftar as $data) {
                    echo '
                        <div class="col-md-4 d-flex">
                            <div class="card w-100">
                                <div class="card-body pt-3 text-break">
                                    <h5 class="mb-1"><a href="' . $alamat($kategoriAktif, $halaman, $data['id']) . '" class="stretched-link"><b>' . Esc($data['Judul']) . '</b></a></h5>
                                    <small class="text-muted">' . Esc(UtcKeLokal($data['CreateAt'], 'd/m/Y H:i T')) . '</small>
                                    <p class="mt-3 mb-0">' . Esc(PotongTeks($data['Deskripsi'], 120)) . '</p>
                                </div>
                            </div>
                        </div>
                    ';
                }
            ?>
        </div>

        <!-- Paging -->
        <div class="row align-items-center">
            <div class="col-6">
                <small>Page <?php echo $halaman; ?> Of <?php echo $JmlHalaman; ?></small>
            </div>
            <div class="col-6 text-end">
                <?php
                    // Tombol dinonaktifkan jika tidak ada halaman pada arah tersebut
                    foreach ([[$halaman - 1, 'bi-chevron-left', 'Halaman Sebelumnya'], [$halaman + 1, 'bi-chevron-right', 'Halaman Berikutnya']] as [$nomor, $ikon, $judul]) {
                        if ($nomor < 1 || $nomor > $JmlHalaman) {
                            echo '<button type="button" class="btn btn-md btn-info btn-floating" title="' . $judul . '" disabled><i class="bi ' . $ikon . '"></i></button> ';
                        } else {
                            echo '<a href="' . $alamat($kategoriAktif, $nomor) . '" class="btn btn-md btn-info btn-floating" title="' . $judul . '"><i class="bi ' . $ikon . '"></i></a> ';
                        }
                    }
                ?>
            </div>
        </div>
    </section>
