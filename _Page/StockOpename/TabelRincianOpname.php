<?php
    // Validasi sesi dan izin membuka rincian stok opname
    $KodeIzin   = 'Detail Stok Opname';
    $KolomTabel = 9;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";

    // Harga pokok dan nilai selisih memerlukan izin khusus
    $IjinHarga  = IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') === 'Ada';
    $KolomTabel = $IjinHarga ? 9 : 7;
    $sesi = JalankanQuery($Conn, "SELECT id_stok_opename, status FROM stok_opename WHERE id_stok_opename = ?", [(int)($_POST['id_stok_opename'] ?? 0)])->fetch_assoc();
    if (empty($sesi)) {
        echo '<tr><td colspan="' . $KolomTabel . '" class="text-center"><span class="text-danger">Sesi stok opname tidak ditemukan.</span></td></tr>';
        exit;
    }
    $id_stok_opename = (int)$sesi['id_stok_opename'];

    // Sesi yang sudah selesai terkunci sehingga hanya memiliki opsi detail
    $IjinEdit = (int)$sesi['status'] === 0 && IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Stok Opname') === 'Ada';

    // Filter kondisi hitung
    $daftarKondisi = [
        'belum'   => 't.id_stok_opename_barang IS NULL',
        'sudah'   => 't.id_stok_opename_barang IS NOT NULL',
        'selisih' => 't.stok_gap <> 0'
    ];
    $pilihan   = is_string($_POST['kondisi'] ?? null) ? $_POST['kondisi'] : '';
    $kolomUrut = array_merge(['stok_awal', 'stok_akhir', 'stok_gap'], $IjinHarga ? ['harga', 'jumlah'] : []);
    foreach (DataTabel($Conn, 't.*', SumberRincian($id_stok_opename), ['kode_barang', 'nama_barang'], 'id_barang', $KolomTabel, $daftarKondisi[$pilihan] ?? '', $kolomUrut) as $data) {
        $id            = $id_stok_opename . '-' . (int)$data['id_barang'];
        $SudahDihitung = $data['id_stok_opename_barang'] !== null;
        $menu = [['ModalDetailRincianOpname', 'bi-info-circle', 'Detail']];
        if ($IjinEdit) {
            $menu[] = ['ModalEditRincianOpname', 'bi-pencil', 'Edit'];
        }
        if ($IjinEdit && $SudahDihitung) {
            $menu[] = ['ModalHapusRincianOpname', 'bi-x', 'Hapus'];
        }
        echo '
            <tr>
                <td align="center">' . $data['no'] . '</td>
                <td align="left"><a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalDetailRincianOpname" data-id="' . $id . '">' . Esc($data['kode_barang']) . '</a></td>
                <td align="left">' . Esc($data['nama_barang']) . '</td>
        ';
        if ($IjinHarga) {
            echo '<td align="right">' . TampilRupiah($data['harga']) . '</td>';
        }
        echo '
                <td align="right">' . FormatAngka($data['stok_awal']) . '</td>
                <td align="right">' . ($SudahDihitung ? FormatAngka($data['stok_akhir']) : '-') . '</td>
                <td align="right"' . ($data['stok_gap'] < 0 ? ' class="text-danger"' : '') . '>' . ($SudahDihitung ? FormatAngka($data['stok_gap']) : '-') . '</td>
        ';
        if ($IjinHarga) {
            echo '<td align="right">' . ($SudahDihitung ? LabelSelisihRupiah($data['jumlah']) : '-') . '</td>';
        }
        echo '
                <td align="center">' . TombolOpsi($menu, $id) . '</td>
            </tr>
        ';
    }
?>
