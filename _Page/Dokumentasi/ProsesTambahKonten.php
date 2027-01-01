<?php
    // Validasi sesi, izin, token CSRF, dan isi konten
    $KodeIzin  = 'Edit Dokumentasi';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiDokumentasi.php";
    $html = AmbilIsiKonten();

    // Tambahkan konten pada urutan terakhir
    UbahDokumentasi(function ($daftar) use ($html) {
        $posisi = PosisiDokumentasi($daftar, $_POST['id'] ?? '');
        $daftar[$posisi]['Content'][] = ['order' => 0, 'htmlContent' => $html];
        $daftar[$posisi]['UpdateAt']  = WaktuDokumentasi();
        return $daftar;
    });
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Dokumentasi', 'Tambah Isi Konten Dokumentasi');
    PesanBerhasil('NotifikasiTambahKonten');
?>
