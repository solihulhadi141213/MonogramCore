<?php
    // Validasi sesi dan izin membuka daftar level akses
    $KodeIzin   = 'Daftar Entitas Akses';
    $KolomTabel = 6;
    include "../Akses/_ValidasiRequest.php";

    // Menu opsi disusun hanya dari tindakan yang diizinkan
    $menu = [['ModalDetailEntitias', 'bi-info-circle', 'Detail']];
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Update Entitas Akses') === 'Ada') {
        $menu[] = ['ModalEditAksesEntitas', 'bi-pencil', 'Edit'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Delete Entitas Akses') === 'Ada') {
        $menu[] = ['ModalHapusAksesEntitas', 'bi-x', 'Hapus'];
    }

    // Tampilkan data beserta jumlah pengguna dan fitur bawaan
    $select = "t.uuid_akses_entitas, t.akses, t.keterangan, (SELECT COUNT(*) FROM akses a WHERE a.akses = t.akses) AS pengguna, (SELECT COUNT(*) FROM akses_referensi r WHERE r.uuid_akses_entitas = t.uuid_akses_entitas) AS fitur";
    foreach (DataTabel($Conn, $select, 'akses_entitas', ['akses', 'keterangan'], 'uuid_akses_entitas', 6) as $data) {
        echo '
            <tr>
                <td align="center">' . $data['no'] . '</td>
                <td align="left"><a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalDetailEntitias" data-id="' . Esc($data['uuid_akses_entitas']) . '">' . Esc($data['akses']) . '</a></td>
                <td align="left">' . Esc($data['keterangan']) . '</td>
                <td align="left">' . $data['pengguna'] . ' Orang</td>
                <td align="left">' . $data['fitur'] . ' Fitur</td>
                <td align="center">' . TombolOpsi($menu, $data['uuid_akses_entitas']) . '</td>
            </tr>
        ';
    }
?>
