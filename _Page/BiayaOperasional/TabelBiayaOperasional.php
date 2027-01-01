<?php
    // Validasi sesi dan izin membuka daftar biaya operasional
    $KodeIzin   = 'Daftar Biaya Operasional';
    $KolomTabel = 5;
    include "../Akses/_ValidasiRequest.php";

    // Menu opsi disusun hanya dari tindakan yang diizinkan
    $menu       = [];
    $IjinDetail = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Biaya Operasional') === 'Ada';
    if ($IjinDetail) {
        $menu[] = ['ModalDetailBiayaOperasional', 'bi-info-circle', 'Detail'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Riwayat Biaya Operasional') === 'Ada') {
        $menu[] = ['ModalRiwayat', 'bi-clock-history', 'Riwayat Transaksi'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Biaya Operasional') === 'Ada') {
        $menu[] = ['ModalEditBiayaOperasional', 'bi-pencil', 'Edit'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Biaya Operasional') === 'Ada') {
        $menu[] = ['ModalHapusBiayaOperasional', 'bi-x', 'Hapus'];
    }

    // Jumlah adalah total nominal transaksi yang memakai biaya tersebut
    $sumber = "(SELECT b.id_biaya_operasional, b.nama_biaya_operasional, b.kategori_biaya_operasional, b.deskripsi_biaya_operasional,
        COALESCE((SELECT SUM(x.jumlah) FROM transaksi x WHERE x.id_biaya_operasional = b.id_biaya_operasional), 0) AS jumlah_transaksi
        FROM biaya_operasional b)";
    foreach (DataTabel($Conn, 't.*', $sumber, ['nama_biaya_operasional', 'kategori_biaya_operasional', 'deskripsi_biaya_operasional'], 'id_biaya_operasional', 5, '', ['jumlah_transaksi']) as $data) {
        $id   = (int)$data['id_biaya_operasional'];
        $nama = Esc($data['nama_biaya_operasional']);
        if ($IjinDetail) {
            $nama = '<a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalDetailBiayaOperasional" data-id="' . $id . '">' . $nama . '</a>';
        }
        echo '
            <tr>
                <td align="center">' . $data['no'] . '</td>
                <td align="left">' . $nama . '</td>
                <td align="left">' . Esc($data['kategori_biaya_operasional']) . '</td>
                <td align="right">' . number_format((float)$data['jumlah_transaksi'], 0, ',', '.') . '</td>
                <td align="center">' . TombolOpsi($menu, $id) . '</td>
            </tr>
        ';
    }
?>
