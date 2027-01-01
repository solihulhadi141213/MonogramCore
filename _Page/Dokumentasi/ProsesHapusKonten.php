<?php
    // Validasi sesi, izin, dan token CSRF
    $KodeIzin  = 'Edit Dokumentasi';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiDokumentasi.php";
    [$id, $order, $sidik] = AmbilSasaranKonten();

    // Hapus satu baris konten, nomor urut disusun ulang saat disimpan
    UbahDokumentasi(function ($daftar) use ($id, $order, $sidik) {
        $posisi = PosisiDokumentasi($daftar, $id);
        array_splice($daftar[$posisi]['Content'], PosisiKonten($daftar[$posisi], $order, $sidik), 1);
        $daftar[$posisi]['UpdateAt'] = WaktuDokumentasi();
        return $daftar;
    });
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Dokumentasi', 'Hapus Isi Konten Dokumentasi');
    PesanBerhasil('NotifikasiHapusKonten');
?>
