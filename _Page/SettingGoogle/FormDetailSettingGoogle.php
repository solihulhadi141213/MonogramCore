<?php
    // Validasi izin lalu tampilkan detail kredensial Google
    $KodeIzin = 'Detail Kredensial Google';
    include "../Akses/_ValidasiRequest.php";
    $DataSettingGoogle = AmbilDataWajib($Conn, 'setting_google', 'id_setting_google', 'Kredensial Google');
    include "_RingkasanSettingGoogle.php";

    // Client secret baru diambil dari server saat tombol mata ditekan
    $tombol = IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Client Secret Google') !== 'Ada' ? '' : '
        <button type="button" class="btn btn-sm btn-outline-secondary btn-floating ms-2" id="TombolLihatSecret" data-id="' . (int)$DataSettingGoogle['id_setting_google'] . '" data-csrf="' . TokenCsrf() . '" title="Tampilkan Client Secret" aria-label="Tampilkan Client Secret">
            <i class="bi bi-eye"></i>
        </button>';
    BarisDetail('Client Secret', '<span id="ClientSecretTampil">********</span>' . $tombol);
?>
