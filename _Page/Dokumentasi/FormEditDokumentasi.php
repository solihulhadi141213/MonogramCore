<?php
    // Validasi izin lalu tampilkan form berisi data utama dokumentasi saat ini
    $KodeIzin = 'Edit Dokumentasi';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiDokumentasi.php";
    include "_InputDokumentasi.php";

    // Halaman kelola konten mengirim sasaran berisi satu bagian, daftar dokumentasi hanya mengirim ID
    $sasaran         = is_array($_POST['sasaran'] ?? null) ? $_POST['sasaran'] : ['id' => $_POST['id'] ?? ''];
    $Bagian          = BagianDipilih($sasaran['bagian'] ?? '');
    $DataDokumentasi = AmbilDokumentasiWajib($sasaran['id'] ?? '');
    $Prefix          = 'Edit';
    echo '<input type="hidden" name="id" value="' . Esc($DataDokumentasi['id']) . '">';
    echo '<input type="hidden" name="bagian" value="' . (count($Bagian) === 1 ? Esc($Bagian[0]) : '') . '">';
    include "_FieldDokumentasi.php";
?>
