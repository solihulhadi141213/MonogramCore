<?php
    // Berkas pendukung: halaman detail bantuan, dimuat oleh Help.php.
    if (!function_exists('BacaDokumentasi')) {
        http_response_code(404);
        exit;
    }

    // Cari dokumentasi berdasarkan ID; kosong jika tidak ditemukan
    $daftar          = array_column(BacaDokumentasi(), null, 'id');
    $DataDokumentasi = $daftar[$_GET['id']] ?? null;
?>
    <div class="pagetitle d-flex justify-content-between align-items-start">
        <div>
            <h1>
                <a href="index.php?Page=Help">
                    <i class="bi bi-question-circle"></i> Bantuan
                </a>
            </h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?php echo $alamat($kategoriAktif, $halaman); ?>">Bantuan</a></li>
                    <li class="breadcrumb-item active">Detail</li>
                </ol>
            </nav>
        </div>
        <a href="<?php echo $alamat($kategoriAktif, $halaman); ?>" class="btn btn-md btn-dark btn-floating flex-shrink-0" title="Kembali">
            <i class="bi bi-arrow-left"></i>
        </a>
    </div>
    <section class="section dashboard">
        <?php if ($DataDokumentasi === null) { ?>
            <div class="alert alert-danger" role="alert"><small>Bantuan tidak ditemukan. Data mungkin sudah dihapus.</small></div>
        <?php } else { ?>
            <div class="card">
                <div class="card-header mb-3 text-break">
                    <h5 class="mb-0"><b><?php echo Esc($DataDokumentasi['Judul']); ?></b></h5>
                    <small class="text-muted"><?php echo Esc($DataDokumentasi['Kategori']); ?></small>
                </div>
                <div class="card-body">
                    <p class="text-muted fst-italic text-break"><?php echo nl2br(Esc($DataDokumentasi['Deskripsi'])); ?></p>
                    <?php
                        // HTML disaring kembali saat tampil karena file JSON dapat diubah di luar aplikasi
                        foreach ($DataDokumentasi['Content'] as $konten) {
                            echo '<div class="isi-konten">' . BersihkanHtml($konten['htmlContent']) . '</div>';
                        }
                    ?>
                </div>
                <div class="card-footer">
                    <div class="row">
                        <div class="col-6 text-break">
                            <small><?php echo Esc($DataDokumentasi['CreatBy']); ?></small>
                        </div>
                        <div class="col-6 text-end">
                            <small class="text-muted"><?php echo Esc(UtcKeLokal($DataDokumentasi['CreateAt'], 'd/m/Y H:i T')); ?></small>
                        </div>
                    </div>
                </div>
            </div>
        <?php } ?>
    </section>
