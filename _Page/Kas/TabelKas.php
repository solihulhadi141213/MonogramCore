<?php
    // Validasi sesi dan izin membuka daftar kas
    $KodeIzin   = 'Daftar Kas';
    $KolomTabel = 6;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKas.php";

    // Kolom jumlah hanya tersedia dan dapat diurutkan untuk pengguna dengan izin Lihat Saldo Kas
    $IjinSaldo = IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Saldo Kas') === 'Ada';

    // Menu opsi disusun hanya dari tindakan yang diizinkan
    $menu       = [];
    $IjinDetail = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Kas') === 'Ada';
    if ($IjinDetail) {
        $menu[] = ['ModalDetailKas', 'bi-info-circle', 'Detail'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Riwayat Kas') === 'Ada') {
        $menu[] = ['ModalRiwayat', 'bi-clock-history', 'Riwayat Mutasi'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Kas') === 'Ada') {
        $menu[] = ['ModalEditKas', 'bi-pencil', 'Edit'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Kas') === 'Ada') {
        $menu[] = ['ModalHapusKas', 'bi-x', 'Hapus'];
    }

    // Nomor rekening disensor dan tidak dapat dicari agar digitnya tidak bisa ditebak lewat pencarian
    foreach (DataTabel($Conn, 't.*', $IjinSaldo ? SumberKas() : 'kas', ['nama_kas', 'rekening_bank', 'rekening_an'], 'id_kas', $IjinSaldo ? 6 : 5, '', $IjinSaldo ? ['jumlah_kas'] : []) as $data) {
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
                ' . ($IjinSaldo ? '<td align="right">' . TampilJumlahKas($data['jumlah_kas']) . '</td>' : '') . '
                <td align="center">' . TombolOpsi($menu, $id) . '</td>
            </tr>
        ';
    }
?>
