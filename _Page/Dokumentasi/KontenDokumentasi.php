<?php
    // Validasi izin lalu tampilkan data utama dan isi konten dokumentasi
    $KodeIzin = 'Dokumentasi Sistem';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiDokumentasi.php";
    $DataDokumentasi = AmbilDokumentasiWajib($_POST['id'] ?? '');
    $IjinEdit        = IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Dokumentasi') === 'Ada';
    $jumlah          = count($DataDokumentasi['Content']);

    // Bagian data utama dapat diubah dengan klik dua kali atau tombol Enter jika pengguna berizin
    $ubah = function ($bagian) use ($DataDokumentasi, $IjinEdit) {
        if (!$IjinEdit) {
            return '';
        }
        return ' data-id="' . Esc(json_encode(['id' => $DataDokumentasi['id'], 'bagian' => $bagian])) . '" data-ubah="1" tabindex="0" role="button" title="Klik 2x untuk mengubah ' . strtolower($bagian) . '"';
    };
?>
<div class="card-header mb-3">
    <div class="row">
        <div class="col-7 text-break">
            <h5 class="mb-0"<?php echo $ubah('Judul'); ?>><b><?php echo Esc($DataDokumentasi['Judul']); ?></b></h5>
            <small class="text-muted"<?php echo $ubah('Kategori'); ?>><?php echo Esc($DataDokumentasi['Kategori']); ?></small>
        </div>
        <div class="col-5 text-end text-break">
            <span<?php echo $ubah('Author'); ?>><?php echo Esc($DataDokumentasi['CreatBy']); ?></span><br>
            <small class="text-muted"<?php echo $ubah('Tanggal'); ?>><?php echo Esc(UtcKeLokal($DataDokumentasi['CreateAt'], 'd/m/Y H:i T')); ?></small>
        </div>
    </div>
</div>
<div class="card-body">
    <p class="text-muted fst-italic text-break"<?php echo $ubah('Deskripsi'); ?>><?php echo nl2br(Esc($DataDokumentasi['Deskripsi'])); ?></p>
    <hr>
    <?php
        if ($jumlah === 0) {
            echo '<p class="text-center text-muted">Belum ada isi konten.</p>';
        }
        foreach ($DataDokumentasi['Content'] as $i => $konten) {
            // Arah pindah hanya ditampilkan jika masih ada baris pada arah tersebut
            $menu = [['ModalEditKonten', 'bi-pencil', 'Edit'], ['ModalHapusKonten', 'bi-x', 'Hapus']];
            if ($i > 0) {
                $menu[] = ['.pindah-ke-atas', 'bi-arrow-up', 'Pindah Ke Atas'];
            }
            if ($i < $jumlah - 1) {
                $menu[] = ['.pindah-ke-bawah', 'bi-arrow-down', 'Pindah Ke Bawah'];
            }
            $sasaran = json_encode(['id' => $DataDokumentasi['id'], 'order' => $konten['order'], 'sidik' => md5($konten['htmlContent'])]);

            // HTML disaring kembali saat tampil karena file JSON dapat diubah di luar aplikasi
            echo '
                <div class="baris-konten">
                    ' . ($IjinEdit ? '<div class="baris-konten__opsi">' . TombolOpsi($menu, $sasaran) . '</div>' : '') . '
                    <div class="isi-konten">' . BersihkanHtml($konten['htmlContent']) . '</div>
                </div>
                <hr>
            ';
        }
    ?>
    <?php if ($IjinEdit) { ?>
        <button type="button" class="tombol-tambah-konten" data-bs-toggle="modal" data-bs-target="#ModalTambahKonten" data-id="<?php echo Esc($DataDokumentasi['id']); ?>">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Tambah Konten</span>
        </button>
    <?php } ?>
</div>
