<?php
    // Validasi sesi, izin, dan token CSRF
    $KodeIzin  = 'Hapus Dokumentasi';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiDokumentasi.php";

    // Hapus dokumentasi beserta seluruh isi kontennya
    UbahDokumentasi(function ($daftar) {
        unset($daftar[PosisiDokumentasi($daftar, $_POST['id'] ?? '')]);
        return $daftar;
    });
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Dokumentasi', 'Hapus Dokumentasi');
    PesanBerhasil('NotifikasiHapusDokumentasi');
?>
