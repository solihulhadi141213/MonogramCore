<?php
    // Validasi sesi dan izin membuka daftar mutasi kas
    $KodeIzin   = 'Daftar Mutasi Kas';
    $KolomTabel = 9;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiMutasiKas.php";

    // Menu opsi disusun hanya dari tindakan yang diizinkan
    $menu       = [];
    $IjinDetail = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Mutasi Kas') === 'Ada';
    if ($IjinDetail) {
        $menu[] = ['ModalDetailMutasiKas', 'bi-info-circle', 'Detail'];
    }
    $menuUbah = [];
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Mutasi Kas') === 'Ada') {
        $menuUbah[] = ['ModalEditMutasiKas', 'bi-pencil', 'Edit'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Mutasi Kas') === 'Ada') {
        $menuUbah[] = ['ModalHapusMutasiKas', 'bi-trash', 'Hapus'];
    }
    // Saldo awal hanya dapat diubah dengan izin Saldo Awal Kas
    $IjinSaldoAwal = IjinAksesSaya($Conn, $SessionIdAkses, 'Saldo Awal Kas') === 'Ada';

    foreach (DataTabel($Conn, 't.*', SUMBER_MUTASI, ['kode_transaksi'], 'id_transaksi', 9, SyaratMutasi($Conn), URUTAN_MUTASI) as $data) {
        $id   = (int)$data['id_transaksi'];
        $kode = Esc($data['kode_transaksi']);
        if ($IjinDetail) {
            $kode = '<a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalDetailMutasiKas" data-id="' . $id . '">' . $kode . '</a>';
        }
        echo '
            <tr>
                <td align="center">' . $data['no'] . '</td>
                <td align="left">' . $kode . '</td>
                <td align="left">' . Esc(UtcKeLokal($data['datetime_transaksi'], 'd/m/Y H:i T')) . '</td>
                <td align="left">' . ($data['kategori_transaksi'] === 'Saldo Awal' ? '<span class="badge bg-warning text-dark">Saldo Awal</span>' : Esc($data['nama_kas_asal'])) . '</td>
                <td align="left">' . Esc($data['nama_kas_tujuan']) . '</td>
                <td align="right" class="text-nowrap">' . TampilJumlahKas($data['jumlah']) . '</td>
                <td align="right" class="text-nowrap">' . TampilJumlahKas($data['biaya']) . '</td>
                <td align="left">' . LabelMetode($data['metode']) . '</td>
                <td align="center">' . TombolOpsi($data['kategori_transaksi'] === 'Saldo Awal' && !$IjinSaldoAwal ? $menu : array_merge($menu, $menuUbah), $id) . '</td>
            </tr>
        ';
    }
?>
