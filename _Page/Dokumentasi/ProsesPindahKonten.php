<?php
    // Validasi sesi, izin, token CSRF, dan arah pindah
    $KodeIzin  = 'Edit Dokumentasi';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiDokumentasi.php";
    [$id, $order, $sidik] = AmbilSasaranKonten();
    $arah = $_POST['arah'] ?? '';
    if (!in_array($arah, ['atas', 'bawah'], true)) {
        PesanGagal('Arah pindah tidak valid.');
    }

    // Tukar posisi dengan baris di atas atau di bawahnya
    UbahDokumentasi(function ($daftar) use ($id, $order, $sidik, $arah) {
        $posisi = PosisiDokumentasi($daftar, $id);
        $baris  = PosisiKonten($daftar[$posisi], $order, $sidik);
        $tujuan = $baris + ($arah === 'atas' ? -1 : 1);
        $konten = $daftar[$posisi]['Content'];
        if (!isset($konten[$tujuan])) {
            PesanGagal('Isi konten sudah berada di posisi paling ' . $arah . '.');
        }
        [$konten[$baris], $konten[$tujuan]] = [$konten[$tujuan], $konten[$baris]];
        $daftar[$posisi]['Content']  = $konten;
        $daftar[$posisi]['UpdateAt'] = WaktuDokumentasi();
        return $daftar;
    });
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Dokumentasi', 'Pindah Isi Konten Dokumentasi');
    PesanBerhasil('NotifikasiPindahKonten');
?>
