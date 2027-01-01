<?php
    // Validasi sesi dan izin membuka daftar supplier
    $KodeIzin   = 'Daftar Supplier';
    $KolomTabel = 6;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiSupplier.php";

    // Menu opsi disusun hanya dari tindakan yang diizinkan
    $menu       = [];
    $IjinDetail = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Supplier') === 'Ada';
    if ($IjinDetail) {
        $menu[] = ['ModalDetailSupplier', 'bi-info-circle', 'Detail'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Riwayat Supplier') === 'Ada') {
        $menu[] = ['ModalRiwayat', 'bi-clock-history', 'Riwayat Transaksi'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Supplier') === 'Ada') {
        $menu[] = ['ModalEditSupplier', 'bi-pencil', 'Edit'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Supplier') === 'Ada') {
        $menu[] = ['ModalHapusSupplier', 'bi-x', 'Hapus'];
    }

    // Tampilkan data; tiga digit terakhir kontak selalu disensor pada daftar
    $select = "t.id_supplier, t.nama_supplier, t.kontak_supplier, t.email_supplier, t.rekening_nomor";
    foreach (DataTabel($Conn, $select, 'supplier', ['nama_supplier', 'kontak_supplier', 'email_supplier', 'alamat_supplier'], 'id_supplier', 6) as $data) {
        $id   = (int)$data['id_supplier'];
        $nama = Esc($data['nama_supplier']);
        if ($IjinDetail) {
            $nama = '<a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalDetailSupplier" data-id="' . $id . '">' . $nama . '</a>';
        }
        $rekening = trim((string)$data['rekening_nomor']) !== '' ? '<span class="badge bg-success">Tersedia</span>' : '<span class="badge bg-secondary">Tidak</span>';
        echo '
            <tr>
                <td align="center">' . $data['no'] . '</td>
                <td align="left">' . $nama . '</td>
                <td align="left">' . Esc(SensorNomor($data['kontak_supplier'])) . '</td>
                <td align="left">' . NilaiSupplier($data['email_supplier']) . '</td>
                <td align="left">' . $rekening . '</td>
                <td align="center">' . TombolOpsi($menu, $id) . '</td>
            </tr>
        ';
    }
?>
