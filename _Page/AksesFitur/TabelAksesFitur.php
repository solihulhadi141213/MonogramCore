<?php
    // Validasi sesi dan izin membuka daftar fitur
    $KodeIzin   = 'Daftar Fitur Akses';
    $KolomTabel = 6;
    include "../Akses/_ValidasiRequest.php";

    // Menu opsi disusun hanya dari tindakan yang diizinkan
    $menu = [['ModalDetailFitur', 'bi-info-circle', 'Detail']];
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Update Fitur Akses') === 'Ada') {
        $menu[] = ['ModalEditFitur', 'bi-pencil', 'Edit'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Delete Fitur Akses') === 'Ada') {
        $menu[] = ['ModalHapusFitur', 'bi-x', 'Hapus'];
    }

    // Tampilkan data beserta jumlah pengguna setiap fitur
    $select = "t.id_akses_fitur, t.kategori, t.nama, t.kode, (SELECT COUNT(*) FROM akses_ijin i WHERE i.id_akses_fitur = t.id_akses_fitur) AS jumlah";
    foreach (DataTabel($Conn, $select, 'akses_fitur', ['kategori', 'nama', 'kode', 'keterangan'], 'id_akses_fitur', 6) as $data) {
        $id    = (int)$data['id_akses_fitur'];
        $label = $data['jumlah'] > 0 ? '<span class="badge bg-success">' . $data['jumlah'] . ' Orang</span>' : '<span class="badge bg-secondary">Belum Ada</span>';
        echo '
            <tr>
                <td align="center">' . $data['no'] . '</td>
                <td align="left">' . Esc($data['kategori']) . '</td>
                <td align="left"><a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalDetailFitur" data-id="' . $id . '">' . Esc($data['nama']) . '</a></td>
                <td align="left"><small class="text-muted">' . Esc($data['kode']) . '</small></td>
                <td align="left">' . $label . '</td>
                <td align="center">' . TombolOpsi($menu, $id) . '</td>
            </tr>
        ';
    }
?>
