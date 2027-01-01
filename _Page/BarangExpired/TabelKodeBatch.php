<?php
    // Validasi sesi dan izin membuka daftar kode batch
    $KodeIzin   = 'Daftar Kode Batch';
    $KolomTabel = 9;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiKodeBatch.php";

    // Menu opsi disusun hanya dari tindakan yang diizinkan
    $menu       = [];
    $IjinDetail = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Kode Batch') === 'Ada';
    if ($IjinDetail) {
        $menu[] = ['ModalDetailKodeBatch', 'bi-info-circle', 'Detail'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Riwayat Kode Batch') === 'Ada') {
        $menu[] = ['ModalRiwayat', 'bi-clock-history', 'Riwayat Transaksi'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Kode Batch') === 'Ada') {
        $menu[] = ['ModalEditKodeBatch', 'bi-pencil', 'Edit'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Kode Batch') === 'Ada') {
        $menu[] = ['ModalHapusKodeBatch', 'bi-x', 'Hapus'];
    }

    // Filter kondisi memakai aturan yang sama dengan penanda pada LabelKedaluwarsa()
    $kondisi = [
        'segera'      => SyaratPerhatian('batch_segera'),
        'kedaluwarsa' => SyaratPerhatian('batch_kedaluwarsa')
    ][is_string($_POST['kondisi'] ?? null) ? $_POST['kondisi'] : ''] ?? '';
    foreach (DataTabel($Conn, 't.*', SUMBER_BATCH, ['kode_barang', 'nama_barang', 'no_batch', 'status'], 'id_barang_bacth', 9, $kondisi, ['qty_batch', 'expired_date', 'reminder_date']) as $data) {
        $id   = (int)$data['id_barang_bacth'];
        $nama = Esc($data['nama_barang']);
        if ($IjinDetail) {
            $nama = '<a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalDetailKodeBatch" data-id="' . $id . '">' . $nama . '</a>';
        }
        echo '
            <tr>
                <td align="center">' . $data['no'] . '</td>
                <td align="left">' . Esc($data['kode_barang']) . '</td>
                <td align="left">' . $nama . '</td>
                <td align="left">' . Esc($data['no_batch']) . '</td>
                <td align="right">' . FormatAngka($data['qty_batch']) . '</td>
                <td align="left">' . TampilTanggal($data['expired_date']) . LabelKedaluwarsa($data) . '</td>
                <td align="left">' . TampilTanggal($data['reminder_date']) . '</td>
                <td align="left">' . Esc($data['status']) . '</td>
                <td align="center">' . TombolOpsi($menu, $id) . '</td>
            </tr>
        ';
    }
?>
