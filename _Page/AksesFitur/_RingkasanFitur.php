<?php
    // Berkas pendukung: ringkasan fitur untuk modal detail dan konfirmasi hapus.
    if (empty($DataFitur)) {
        http_response_code(404);
        exit;
    }
    $JumlahPengguna = (int)$Conn->query("SELECT COUNT(*) AS jumlah FROM akses_ijin WHERE id_akses_fitur = " . (int)$DataFitur['id_akses_fitur'])->fetch_assoc()['jumlah'];
    BarisDetail('Nama Fitur', Esc($DataFitur['nama']));
    BarisDetail('Kategori', Esc($DataFitur['kategori']));
    BarisDetail('Kode Fitur', Esc($DataFitur['kode']));
    BarisDetail('Keterangan', nl2br(Esc($DataFitur['keterangan'])));
    BarisDetail('Pengguna', $JumlahPengguna . ' Orang');
?>
