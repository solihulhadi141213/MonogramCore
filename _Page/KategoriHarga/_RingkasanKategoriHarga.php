<?php
    // Berkas pendukung: ringkasan kategori harga untuk modal detail dan konfirmasi hapus.
    // Menyediakan $JumlahBarang, yaitu banyaknya barang yang memiliki harga jual pada kategori ini.
    if (empty($DataKategoriHarga)) {
        http_response_code(404);
        exit;
    }
    $stmt = $Conn->prepare("SELECT COUNT(*) AS jumlah FROM barang_harga WHERE id_barang_kategori_harga = ?");
    $stmt->bind_param("i", $DataKategoriHarga['id_barang_kategori_harga']);
    $stmt->execute();
    $JumlahBarang = (int)$stmt->get_result()->fetch_assoc()['jumlah'];
    $stmt->close();

    $keterangan = trim((string)$DataKategoriHarga['keterangan']);
    BarisDetail('Kategori Harga', Esc($DataKategoriHarga['kategori_harga']));
    BarisDetail('Keterangan', $keterangan === '' ? '-' : nl2br(Esc($keterangan)));
    BarisDetail('Dipakai Pada', number_format($JumlahBarang, 0, ',', '.') . ' barang');
?>