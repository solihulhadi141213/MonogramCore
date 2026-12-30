<?php
    // Validasi izin lalu sesuaikan input kata kunci dengan dasar pencarian
    $KodeIzin = 'Daftar Fitur Akses';
    include "../Akses/_ValidasiRequest.php";
    echo '<label for="keyword">Kata Kunci</label>';
    if (($_POST['keyword_by'] ?? '') === 'kategori') {
        echo '<select name="keyword" id="keyword" class="form-control"><option value="">Pilih</option>';
        foreach ($Conn->query("SELECT DISTINCT kategori FROM akses_fitur ORDER BY kategori ASC") as $data) {
            echo '<option value="' . Esc($data['kategori']) . '">' . Esc($data['kategori']) . '</option>';
        }
        echo '</select>';
    } else {
        echo '<input type="text" name="keyword" id="keyword" class="form-control">';
    }
?>
