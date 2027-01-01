<?php
    // Berkas pendukung: ringkasan kredensial Google untuk modal detail dan konfirmasi hapus
    if (empty($DataSettingGoogle)) {
        http_response_code(404);
        exit;
    }
    BarisDetail('Nama Pengaturan', Esc($DataSettingGoogle['credential_env']));
    BarisDetail('Client ID', Esc($DataSettingGoogle['client_id']));
    BarisDetail('Status', (int)$DataSettingGoogle['status'] === 1 ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Tidak Aktif</span>');
?>
