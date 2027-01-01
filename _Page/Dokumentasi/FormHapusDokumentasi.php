<?php
    // Validasi izin lalu tampilkan ringkasan dokumentasi yang akan dihapus
    $KodeIzin = 'Hapus Dokumentasi';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiDokumentasi.php";
    $DataDokumentasi = AmbilDokumentasiWajib($_POST['id'] ?? '');
    echo '<input type="hidden" name="id" value="' . Esc($DataDokumentasi['id']) . '">';
    include "_RingkasanDokumentasi.php";
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    <?php if (count($DataDokumentasi['Content']) > 0) { ?>
        <b><?php echo count($DataDokumentasi['Content']); ?> baris isi konten</b> ikut terhapus.<br>
    <?php } ?>
    Data yang dihapus tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus dokumentasi tersebut?
</div>
