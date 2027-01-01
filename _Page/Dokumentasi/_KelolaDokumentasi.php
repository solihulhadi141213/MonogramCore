<?php
    // Berkas pendukung: halaman kelola isi konten, dimuat oleh Dokumentasi.php setelah izin diperiksa.
    if (!isset($SessionIdAkses) || !function_exists('IjinAksesSaya')) {
        http_response_code(404);
        exit;
    }
    include_once "_Page/Akses/_FungsiAkses.php";
?>
    <div class="pagetitle d-flex justify-content-between align-items-start">
        <div>
            <h1>
                <a href="index.php?Page=Dokumentasi">
                    <i class="bi bi-book"></i> Dokumentasi
                </a>
            </h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="index.php?Page=Dokumentasi">Dokumentasi</a></li>
                    <li class="breadcrumb-item active">Isi Konten</li>
                </ol>
            </nav>
        </div>
        <a href="index.php?Page=Dokumentasi" class="btn btn-md btn-dark btn-floating flex-shrink-0" title="Kembali">
            <i class="bi bi-arrow-left"></i>
        </a>
    </div>
    <section class="section dashboard">
        <div class="row">
            <div class="col-lg-12">
                <div id="NotifikasiPindahKonten" aria-live="polite">
                    <!-- Pesan kegagalan memindahkan konten muncul disini -->
                </div>
                <div class="card" id="KontenDokumentasi" data-id="<?php echo Esc($_GET['id']); ?>" data-csrf="<?php echo TokenCsrf(); ?>">
                    <!-- Data utama dan isi konten dimuat melalui AJAX -->
                </div>
            </div>
        </div>
    </section>
