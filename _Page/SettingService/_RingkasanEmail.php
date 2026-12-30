<?php
    // Berkas pendukung: ringkasan profil untuk modal detail dan konfirmasi hapus.
    if (empty($DataEmail)) {
        http_response_code(404);
        exit;
    }
    $Ringkasan = [
        'Email'         => $DataEmail['email_gateway'],
        'Nama Pengirim' => $DataEmail['nama_pengirim'],
        'URL Provider'  => $DataEmail['url_provider'],
        'Port'          => $DataEmail['port_gateway'],
        'URL Service'   => $DataEmail['url_service'],
        'Status'        => (int)$DataEmail['status'] === 1 ? 'Aktif' : 'Tidak Aktif'
    ];
    foreach ($Ringkasan as $label => $nilai) {
        echo '
            <div class="row mb-2">
                <div class="col-4">' . $label . '</div>
                <div class="col-8 text-break"><span class="text text-muted">' . htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8') . '</span></div>
            </div>
        ';
    }
?>
