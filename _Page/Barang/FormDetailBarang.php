<?php
    // Validasi izin lalu tampilkan detail barang beserta satuan multi dan harga jual
    $KodeIzin = 'Detail Barang';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiBarang.php";
    $DataBarang = AmbilDataWajib($Conn, 'barang', 'id_barang', 'Barang');
    $id_barang  = (int)$DataBarang['id_barang'];
    $satuan     = Esc($DataBarang['satuan_barang']);
    $deskripsi  = trim((string)$DataBarang['deskripsi_barang']);
    include "_RingkasanBarang.php";

    // Stok dalam setiap satuan multi, contoh: 1,2 Box (1 Box = 10 PCS)
    $daftarStok = [];
    foreach (SatuanMultiBarang($Conn, $id_barang) as $multi) {
        $nama         = Esc($multi['satuan_multi']);
        $daftarStok[] = FormatAngka(StokSatuanMulti($DataBarang['stok_barang'], $multi['konversi_multi'])) . ' ' . $nama . ' <small>(1 ' . $nama . ' = ' . FormatAngka($multi['konversi_multi']) . ' ' . $satuan . ')</small>';
    }
    BarisDetail('Stok Satuan Multi', $daftarStok ? implode('<br>', $daftarStok) : '-');
    BarisDetail('Stok Minimum', FormatAngka($DataBarang['stok_minimum']) . ' ' . $satuan);
    BarisDetail('Deskripsi', $deskripsi === '' ? '-' : nl2br(Esc($deskripsi)));

    // Harga pokok hanya untuk pengguna yang memiliki izin khusus
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') === 'Ada') {
        BarisDetail('Harga Beli', $DataBarang['harga_beli'] === null ? '-' : TampilRupiah($DataBarang['harga_beli']));
    }
    $daftarHarga = [];
    foreach (HargaPerKategori($Conn, $id_barang) as $harga) {
        $daftarHarga[] = Esc($harga['kategori_harga']) . ': ' . ($harga['harga'] === null ? '-' : TampilRupiah($harga['harga']));
    }
    BarisDetail('Harga Jual', $daftarHarga ? implode('<br>', $daftarHarga) : '-');

    // Foto ditampilkan dalam bentuk grid; klik foto untuk membuka ukuran asli
    $daftarFoto = FotoBarang($Conn, $id_barang);
    if ($daftarFoto) {
        echo '<div class="row g-2">';
        foreach ($daftarFoto as $foto) {
            $caption = trim((string)$foto['caption_foto']);
            $url     = UrlFotoBarang($foto['file_foto']);
            echo '
                <div class="col-6 col-sm-4 text-center">
                    <a href="' . $url . '" target="_blank" rel="noopener" title="Buka ukuran asli">
                        <img src="' . $url . '" alt="' . Esc($caption === '' ? 'Foto barang' : $caption) . '" class="foto-barang">
                    </a>
                    <small class="text-muted text-break">' . Esc($caption) . '</small>
                </div>
            ';
        }
        echo '</div>';
    }
?>
