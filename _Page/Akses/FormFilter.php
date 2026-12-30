<?php
    // Validasi izin lalu sesuaikan input kata kunci dengan dasar pencarian
    $KodeIzin = 'Daftar Akses Pengguna';
    include "_ValidasiRequest.php";
    echo '<label for="keyword">Kata Kunci</label>';
    if (($_POST['keyword_by'] ?? '') === 'akses') {
        echo '<select name="keyword" id="keyword" class="form-control">' . OpsiLevelAkses($Conn) . '</select>';
    } else {
        echo '<input type="text" name="keyword" id="keyword" class="form-control">';
    }
?>
