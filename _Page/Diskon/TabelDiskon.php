<?php
    // Validasi sesi dan izin membuka daftar diskon
    $KodeIzin   = 'Daftar Diskon';
    $KolomTabel = 9;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiDiskon.php";

    // Menu opsi disusun hanya dari tindakan yang diizinkan
    $menu       = [];
    $IjinDetail = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Diskon') === 'Ada';
    if ($IjinDetail) {
        $menu[] = ['ModalDetailDiskon', 'bi-info-circle', 'Detail'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Diskon') === 'Ada') {
        $menu[] = ['ModalEditDiskon', 'bi-pencil', 'Edit'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Diskon') === 'Ada') {
        $menu[] = ['ModalHapusDiskon', 'bi-x', 'Hapus'];
    }

    // Filter status memakai aturan yang sama dengan StatusDiskon()
    $sekarang = WaktuUtc();
    $syarat   = [
        [
            'datang'      => "t.datetime_start > '{$sekarang}'",
            'berlangsung' => "t.datetime_start <= '{$sekarang}' AND t.datetime_end > '{$sekarang}'",
            'berakhir'    => "t.datetime_end <= '{$sekarang}'"
        ][is_string($_POST['status'] ?? null) ? $_POST['status'] : ''] ?? '',
        ['semua' => 't.hanya_untuk_member = 0', 'member' => 't.hanya_untuk_member = 1'][is_string($_POST['sasaran'] ?? null) ? $_POST['sasaran'] : ''] ?? ''
    ];
    foreach (DataTabel($Conn, 't.*', SUMBER_DISKON, ['kode_barang', 'nama_barang'], 'id_barang_diskon', 9, implode(' AND ', array_filter($syarat)), ['diskon', 'datetime_start', 'datetime_end']) as $data) {
        $id   = (int)$data['id_barang_diskon'];
        $nama = Esc($data['nama_barang']);
        if ($IjinDetail) {
            $nama = '<a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalDetailDiskon" data-id="' . $id . '">' . $nama . '</a>';
        }
        echo '
            <tr>
                <td align="center">' . $data['no'] . '</td>
                <td align="left">' . Esc($data['kode_barang']) . '</td>
                <td align="left">' . $nama . '</td>
                <td align="right">' . (int)$data['diskon'] . '%</td>
                <td align="left">' . SASARAN_DISKON[(int)$data['hanya_untuk_member']] . '</td>
                <td align="left">' . Esc(UtcKeLokal($data['datetime_start'], 'd/m/Y H:i')) . '</td>
                <td align="left">' . Esc(UtcKeLokal($data['datetime_end'], 'd/m/Y H:i')) . '</td>
                <td align="left">' . LabelStatusDiskon($data) . '</td>
                <td align="center">' . TombolOpsi($menu, $id) . '</td>
            </tr>
        ';
    }
?>
