<?php
    // Berkas pendukung: ringkasan diskon untuk modal detail dan konfirmasi hapus.
    if (empty($DataDiskon) || empty($DataBarang)) {
        http_response_code(404);
        exit;
    }
    BarisDetail('Kode Barang', Esc($DataBarang['kode_barang']));
    BarisDetail('Nama Barang', Esc($DataBarang['nama_barang']));
    BarisDetail('Diskon', (int)$DataDiskon['diskon'] . '%');
    BarisDetail('Berlaku Untuk', SASARAN_DISKON[(int)$DataDiskon['hanya_untuk_member']]);
    BarisDetail('Mulai', Esc(UtcKeLokal($DataDiskon['datetime_start'], 'd/m/Y H:i T')));
    BarisDetail('Berakhir', Esc(UtcKeLokal($DataDiskon['datetime_end'], 'd/m/Y H:i T')));
    BarisDetail('Status', LabelStatusDiskon($DataDiskon));
?>
