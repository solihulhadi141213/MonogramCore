<?php
    // Validasi izin lalu tampilkan editor kosong
    $KodeIzin = 'Edit Dokumentasi';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiDokumentasi.php";
    $DataDokumentasi = AmbilDokumentasiWajib($_POST['id'] ?? '');
?>
<input type="hidden" name="id" value="<?php echo Esc($DataDokumentasi['id']); ?>">
<input type="hidden" name="htmlContent" value="">
<div class="editor-konten"></div>
