<?php
    // Hanya pengguna dengan izin khusus yang dapat membuka client secret
    $KodeIzin  = 'Lihat Client Secret Google';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    header('Cache-Control: no-store');
    $DataSettingGoogle = AmbilDataWajib($Conn, 'setting_google', 'id_setting_google', 'Kredensial Google');

    // Buka client secret dan catat pada log
    $terbuka = DekripsiPasswordEmail($DataSettingGoogle['client_secret']);
    if ($terbuka === false) {
        PesanGagal('Client secret tidak dapat dibuka. Isi ulang melalui form edit atau periksa kunci enkripsi pada .env.');
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Kredensial Google', 'Lihat Client Secret Google');
    echo Esc($terbuka);
?>
