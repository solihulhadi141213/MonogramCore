<?php
    // Validasi izin lalu tampilkan editor berisi konten saat ini
    $KodeIzin = 'Edit Dokumentasi';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiDokumentasi.php";
    [$id, $order, $sidik] = AmbilSasaranKonten();
    $DataDokumentasi = AmbilDokumentasiWajib($id);
    $konten          = $DataDokumentasi['Content'][PosisiKonten($DataDokumentasi, $order, $sidik)];
    InputSasaranKonten($id, $order, $sidik);
?>
<input type="hidden" name="htmlContent" value="<?php echo Esc(BersihkanHtml($konten['htmlContent'])); ?>">
<div class="editor-konten"><?php echo BersihkanHtml($konten['htmlContent']); ?></div>
