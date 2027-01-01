<?php
    // Validasi sesi, izin, token CSRF, dan isi konten
    $KodeIzin  = 'Edit Dokumentasi';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiDokumentasi.php";
    [$id, $order, $sidik] = AmbilSasaranKonten();
    $html = AmbilIsiKonten();

    // Ganti isi konten jika belum diubah pengguna lain
    UbahDokumentasi(function ($daftar) use ($id, $order, $sidik, $html) {
        $posisi = PosisiDokumentasi($daftar, $id);
        $baris  = PosisiKonten($daftar[$posisi], $order, $sidik);
        $daftar[$posisi]['Content'][$baris]['htmlContent'] = $html;
        $daftar[$posisi]['UpdateAt'] = WaktuDokumentasi();
        return $daftar;
    });
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Dokumentasi', 'Edit Isi Konten Dokumentasi');
    PesanBerhasil('NotifikasiEditKonten');
?>
