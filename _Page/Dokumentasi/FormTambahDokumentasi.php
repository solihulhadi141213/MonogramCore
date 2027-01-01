<?php
    // Validasi izin lalu tampilkan form tambah; author, tanggal, dan jam terisi otomatis
    $KodeIzin = 'Tambah Dokumentasi';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiDokumentasi.php";
    include "_InputDokumentasi.php";
    $Prefix          = 'Tambah';
    $Bagian          = BAGIAN_DOKUMENTASI;
    $DataAkun        = AmbilBaris($Conn, 'akses', 'id_akses', $SessionIdAkses);
    $DataDokumentasi = ['Judul' => '', 'Kategori' => '', 'Deskripsi' => '', 'CreatBy' => $DataAkun['nama_akses'] ?? '', 'CreateAt' => WaktuDokumentasi()];
    include "_FieldDokumentasi.php";
?>
