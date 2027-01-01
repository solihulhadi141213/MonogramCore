<?php
    // Judul dan kartu ringkasan riwayat
    include "_MuatRiwayat.php";
    $kartu = RingkasanRiwayat($Conn, $Riwayat);

    // Lebih dari lima kartu dibagi menjadi beberapa baris
    $lebar = count($kartu) > 5 ? 'col-6 col-lg-3' : 'col-6 col-lg';
    $html  = '';
    foreach ($kartu as [$judul, $jenis, $nilai, $keterangan]) {
        $html .= '<div class="' . $lebar . '"><div class="border rounded p-2 h-100"><small class="text-muted">' . $judul . '</small>'
            . '<div class="fw-bold">' . TampilNilai($jenis, $nilai) . '</div>'
            . ($keterangan === '' ? '' : '<small class="text-muted">' . Esc($keterangan) . '</small>') . '</div></div>';
    }
    header('Content-Type: application/json');
    echo json_encode(['judul' => JudulRiwayat($Riwayat), 'kartu' => $html]);
?>
