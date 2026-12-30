<?php
    // Validasi sesi dan izin membuka daftar kas
    $KodeIzin   = 'Daftar Kas';
    $KolomTabel = 5;
    include "../Akses/_ValidasiRequest.php";

    // Menu opsi disusun hanya dari tindakan yang diizinkan
    $menu       = [];
    $IjinDetail = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Kas') === 'Ada';
    if ($IjinDetail) {
        $menu[] = ['ModalDetailKas', 'bi-info-circle', 'Detail'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Kas') === 'Ada') {
        $menu[] = ['ModalEditKas', 'bi-pencil', 'Edit'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Kas') === 'Ada') {
        $menu[] = ['ModalHapusKas', 'bi-x', 'Hapus'];
    }

    // Nomor rekening disensor dan tidak dapat dicari agar digitnya tidak bisa ditebak lewat pencarian
    foreach (DataTabel($Conn, 't.id_kas, t.nama_kas, t.rekening_bank, t.rekening_no', 'kas', ['nama_kas', 'rekening_bank', 'rekening_an'], 'id_kas', 5) as $data) {
        $id   = (int)$data['id_kas'];
        $nama = Esc($data['nama_kas']);
        $bank = trim((string)$data['rekening_bank']);
        if ($IjinDetail) {
            $nama = '<a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalDetailKas" data-id="' . $id . '">' . $nama . '</a>';
        }
        echo '
            <tr>
                <td align="center">' . $data['no'] . '</td>
                <td align="left">' . $nama . '</td>
                <td align="left">' . ($bank === '' ? '-' : Esc($bank)) . '</td>
                <td align="left">' . Esc(SensorNomor($data['rekening_no'])) . '</td>
                <td align="center">' . TombolOpsi($menu, $id) . '</td>
            </tr>
        ';
    }
?>
