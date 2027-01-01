<?php
    // Validasi izin lalu sesuaikan input kata kunci dengan dasar pencarian
    $KodeIzin = 'Dokumentasi Sistem';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiDokumentasi.php";
    echo '<label for="keyword">Kata Kunci</label>';
    if (($_POST['keyword_by'] ?? '') === 'Kategori') {
        echo '<select name="keyword" id="keyword" class="form-control"><option value="">Pilih</option>';
        foreach (KategoriDokumentasi() as $kategori) {
            echo '<option value="' . Esc($kategori) . '">' . Esc($kategori) . '</option>';
        }
        echo '</select>';
    } else {
        echo '<input type="text" name="keyword" id="keyword" class="form-control">';
    }
?>
