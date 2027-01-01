<?php
    // Berkas pendukung: ringkasan dokumentasi untuk modal detail dan konfirmasi hapus.
    if (empty($DataDokumentasi)) {
        http_response_code(404);
        exit;
    }
    BarisDetail('Judul', Esc($DataDokumentasi['Judul']));
    BarisDetail('Kategori', Esc($DataDokumentasi['Kategori']));
    BarisDetail('Deskripsi', nl2br(Esc($DataDokumentasi['Deskripsi'])));
    BarisDetail('Author', Esc($DataDokumentasi['CreatBy']));
    BarisDetail('Tanggal Dibuat', Esc(UtcKeLokal($DataDokumentasi['CreateAt'], 'd/m/Y H:i T')));
    BarisDetail('Tanggal Update', Esc(UtcKeLokal($DataDokumentasi['UpdateAt'], 'd/m/Y H:i T')));
?>
