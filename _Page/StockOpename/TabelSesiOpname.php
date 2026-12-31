<?php
    // Validasi sesi dan izin membuka daftar sesi stok opname
    $KodeIzin   = 'Daftar Stok Opname';
    $KolomTabel = 7;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";

    // Nilai selisih berasal dari harga pokok sehingga memerlukan izin khusus
    $IjinHarga  = IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') === 'Ada';
    $KolomTabel = $IjinHarga ? 7 : 5;
    $IjinDetail = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Stok Opname') === 'Ada';
    $IjinEdit   = IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Stok Opname') === 'Ada';
    $IjinHapus  = IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Stok Opname') === 'Ada';

    // Susun filter status dan rentang tanggal; tanggal hanya dipakai jika formatnya benar
    $syarat = [];
    if (in_array($_POST['status'] ?? '', ['0', '1'], true)) {
        $syarat[] = 't.status = ' . (int)$_POST['status'];
    }
    foreach (['dari' => '>=', 'sampai' => '<='] as $nama => $operator) {
        $tanggal = BacaTanggal($_POST[$nama] ?? null);
        if ($tanggal !== null) {
            $syarat[] = "t.tanggal {$operator} '{$tanggal}'";
        }
    }
    $kolomUrut = array_merge(['status', 'jumlah_item'], $IjinHarga ? ['kelebihan', 'kekurangan'] : []);
    foreach (DataTabel($Conn, 't.*', SUMBER_SESI, ['tanggal'], 'id_stok_opename', $KolomTabel, implode(' AND ', $syarat), $kolomUrut) as $data) {
        $id      = (int)$data['id_stok_opename'];
        $tanggal = TampilTanggal($data['tanggal']);

        // Sesi yang sudah selesai terkunci sehingga tidak memiliki opsi edit
        $menu = [];
        if ($IjinDetail) {
            $menu[]  = ['ModalDetailSesiOpname', 'bi-info-circle', 'Detail'];
            $tanggal = '<a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalDetailSesiOpname" data-id="' . $id . '">' . $tanggal . '</a>';
        }
        if ($IjinEdit && (int)$data['status'] === 0) {
            $menu[] = ['ModalEditSesiOpname', 'bi-pencil', 'Edit'];
        }
        if ($IjinHapus) {
            $menu[] = ['ModalHapusSesiOpname', 'bi-x', 'Hapus'];
        }
        echo '
            <tr>
                <td align="center">' . $data['no'] . '</td>
                <td align="left">' . $tanggal . '</td>
                <td align="right">' . FormatAngka($data['jumlah_item']) . '</td>
        ';
        if ($IjinHarga) {
            echo '
                <td align="right">' . LabelSelisihRupiah($data['kelebihan']) . '</td>
                <td align="right">' . LabelSelisihRupiah($data['kekurangan']) . '</td>
            ';
        }
        echo '
                <td align="left">' . LabelStatusSesi($data['status']) . '</td>
                <td align="center">' . TombolOpsi($menu, $id) . '</td>
            </tr>
        ';
    }
?>
