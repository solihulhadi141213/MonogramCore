<?php
    // Validasi izin lalu tampilkan isi konten yang akan dihapus
    $KodeIzin = 'Edit Dokumentasi';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiDokumentasi.php";
    [$id, $order, $sidik] = AmbilSasaranKonten();
    $DataDokumentasi = AmbilDokumentasiWajib($id);
    $konten          = $DataDokumentasi['Content'][PosisiKonten($DataDokumentasi, $order, $sidik)];
    InputSasaranKonten($id, $order, $sidik);
?>
<div class="area-gulir" tabindex="0" role="region" aria-label="Isi konten yang akan dihapus">
    <div class="isi-konten"><?php echo BersihkanHtml($konten['htmlContent']); ?></div>
</div>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    Data yang dihapus tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus isi konten tersebut?
</div>
