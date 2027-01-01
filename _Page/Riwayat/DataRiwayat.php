<?php
    // Judul dan kartu ringkasan riwayat
    include "_MuatRiwayat.php";
    $html = '';
    foreach (RingkasanRiwayat($Conn, $Riwayat) as [$judul, $jenis, $nilai, $keterangan]) {
        $html .= '<div class="col-6 col-lg"><div class="border rounded p-2 h-100"><small class="text-muted">' . $judul . '</small>'
            . '<div class="fw-bold">' . TampilNilai($jenis, $nilai) . '</div>'
            . ($keterangan === '' ? '' : '<small class="text-muted">' . $keterangan . '</small>') . '</div></div>';
    }
    header('Content-Type: application/json');
    echo json_encode(['judul' => JudulRiwayat($Riwayat), 'kartu' => $html]);
?>
