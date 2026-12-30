<?php
    // Validasi sesi dan izin membuka daftar akun
    $KodeIzin   = 'Daftar Akses Pengguna';
    $KolomTabel = 6;
    include "_ValidasiRequest.php";
    $IjinEdit  = IjinAksesSaya($Conn, $SessionIdAkses, 'Update Akses Pengguna') === 'Ada';
    $IjinIzin  = IjinAksesSaya($Conn, $SessionIdAkses, 'Ijin Akses Pengguna') === 'Ada';
    $IjinHapus = IjinAksesSaya($Conn, $SessionIdAkses, 'Delete Akses Pengguna') === 'Ada';

    // Tampilkan akun beserta jumlah izin dan aktivitasnya
    $select = "t.id_akses, t.nama_akses, t.kontak_akses, t.email_akses, t.akses, t.datetime_daftar, (SELECT COUNT(*) FROM akses_ijin i WHERE i.id_akses = t.id_akses) AS izin, (SELECT COUNT(*) FROM log l WHERE l.id_akses = t.id_akses) AS aktivitas";
    foreach (DataTabel($Conn, $select, 'akses', ['nama_akses', 'kontak_akses', 'email_akses', 'akses'], 'id_akses', 6) as $data) {
        $id = (int)$data['id_akses'];

        // Menu opsi disusun hanya dari tindakan yang diizinkan
        $menu = [['ModalDetailAkses', 'bi-info-circle', 'Detail']];
        if ($IjinEdit) {
            $menu[] = ['ModalEditAkses', 'bi-pencil', 'Ubah Info'];
            $menu[] = ['ModalUbahFotoAkses', 'bi-image', 'Ubah Foto'];
            $menu[] = ['ModalUbahPassword', 'bi-lock', 'Ubah Password'];
        }
        if ($IjinIzin) {
            $menu[] = ['ModalEditLevelAkses', 'bi-tag', 'Ubah Level'];
            $menu[] = ['ModalUbahIzinAkses', 'bi-key', 'Izin Akses'];
        }
        $menu[] = ['ModalLogAkses', 'bi-list-check', 'Log Aktivitas'];

        // Akun yang sedang dipakai tidak dapat dihapus oleh pemiliknya sendiri
        if ($IjinHapus && $id !== (int)$SessionIdAkses) {
            $menu[] = ['ModalHapusAkses', 'bi-x', 'Hapus'];
        }
        echo '
            <tr>
                <td align="center">' . $data['no'] . '</td>
                <td align="left">
                    <a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalDetailAkses" data-id="' . $id . '">' . Esc($data['nama_akses']) . '</a><br>
                    <small class="text-muted">Terdaftar: ' . Esc(UtcKeLokal($data['datetime_daftar'], 'd/m/Y H:i T')) . '</small>
                </td>
                <td align="left">' . Esc($data['kontak_akses'] ?: '-') . '<br><small class="text-muted">' . Esc($data['email_akses']) . '</small></td>
                <td align="left">' . $data['izin'] . ' Fitur<br><small class="text-muted">' . $data['aktivitas'] . ' Aktivitas</small></td>
                <td align="left">' . Esc($data['akses']) . '</td>
                <td align="center">' . TombolOpsi($menu, $id) . '</td>
            </tr>
        ';
    }
?>
