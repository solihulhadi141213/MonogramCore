<?php
    // Batasi form pencarian hanya untuk pengguna yang dapat membuka daftar.
    $KodeIzin = 'Pengaturan Email Gateway';
    include "_ValidasiRequest.php";

    // Sesuaikan jenis input kata kunci dengan dasar pencarian.
    $keyword_by = $_POST['keyword_by'] ?? '';
    echo '<label for="keyword">Kata Kunci</label>';
    if ($keyword_by === 'status') {
        echo '
            <select name="keyword" id="keyword" class="form-control">
                <option value="">Pilih</option>
                <option value="1">Aktif</option>
                <option value="0">Tidak Aktif</option>
            </select>
        ';
    } elseif ($keyword_by === 'port_gateway') {
        echo '<input type="number" name="keyword" id="keyword" class="form-control" min="1" max="65535">';
    } else {
        echo '<input type="text" name="keyword" id="keyword" class="form-control">';
    }
?>
