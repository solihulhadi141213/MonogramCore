<?php
    // Validasi sesi dan izin membuka daftar kredensial Google
    $KodeIzin   = 'Pengaturan Kredensial Google';
    $KolomTabel = 5;
    include "../Akses/_ValidasiRequest.php";

    // Menu opsi disusun hanya dari tindakan yang diizinkan
    $menu       = [];
    $IjinDetail = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Kredensial Google') === 'Ada';
    if ($IjinDetail) {
        $menu[] = ['ModalDetailSettingGoogle', 'bi-info-circle', 'Detail'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Kredensial Google') === 'Ada') {
        $menu[] = ['ModalEditSettingGoogle', 'bi-pencil', 'Edit'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Kredensial Google') === 'Ada') {
        $menu[] = ['ModalHapusSettingGoogle', 'bi-x', 'Hapus'];
    }

    // Teks panjang dipotong menjadi 30 karakter; teks lengkapnya tersedia pada modal detail
    $potong = fn($teks) => Esc(mb_strlen($teks, 'UTF-8') > 30 ? mb_substr($teks, 0, 30, 'UTF-8') . '...' : $teks);
    foreach (DataTabel($Conn, 't.id_setting_google, t.credential_env, t.client_id, t.status', 'setting_google', ['credential_env', 'client_id', 'status'], 'id_setting_google', 5) as $data) {
        $id   = (int)$data['id_setting_google'];
        $nama = $potong($data['credential_env']);
        if ($IjinDetail) {
            $nama = '<a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalDetailSettingGoogle" data-id="' . $id . '">' . $nama . '</a>';
        }
        echo '
            <tr>
                <td align="center">' . $data['no'] . '</td>
                <td align="left">' . $nama . '</td>
                <td align="left">' . $potong($data['client_id']) . '</td>
                <td align="left">' . ((int)$data['status'] === 1 ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Tidak Aktif</span>') . '</td>
                <td align="center">' . TombolOpsi($menu, $id) . '</td>
            </tr>
        ';
    }
?>
