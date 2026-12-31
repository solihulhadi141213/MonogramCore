<?php
    // Validasi sesi dan izin membuka daftar kategori harga
    $KodeIzin   = 'Daftar Kategori Harga';
    $KolomTabel = 4;
    include "../Akses/_ValidasiRequest.php";

    // Menu opsi disusun hanya dari tindakan yang diizinkan
    $menu       = [];
    $IjinDetail = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Kategori Harga') === 'Ada';
    if ($IjinDetail) {
        $menu[] = ['ModalDetailKategoriHarga', 'bi-info-circle', 'Detail'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Kategori Harga') === 'Ada') {
        $menu[] = ['ModalEditKategoriHarga', 'bi-pencil', 'Edit'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Kategori Harga') === 'Ada') {
        $menu[] = ['ModalHapusKategoriHarga', 'bi-x', 'Hapus'];
    }

    // Keterangan dipotong maksimal 20 karakter, teks lengkap tersedia pada modal detail
    foreach (DataTabel($Conn, 't.id_barang_kategori_harga, t.kategori_harga, t.keterangan', 'barang_kategori_harga', ['kategori_harga', 'keterangan'], 'id_barang_kategori_harga', 4) as $data) {
        $id         = (int)$data['id_barang_kategori_harga'];
        $nama       = Esc($data['kategori_harga']);
        $keterangan = trim((string)$data['keterangan']);
        if (mb_strlen($keterangan, 'UTF-8') > 20) {
            $keterangan = rtrim(mb_substr($keterangan, 0, 17, 'UTF-8')) . '...';
        }
        if ($IjinDetail) {
            $nama = '<a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalDetailKategoriHarga" data-id="' . $id . '">' . $nama . '</a>';
        }
        echo '
            <tr>
                <td align="center">' . $data['no'] . '</td>
                <td align="left">' . $nama . '</td>
                <td align="left">' . ($keterangan === '' ? '-' : Esc($keterangan)) . '</td>
                <td align="center">' . TombolOpsi($menu, $id) . '</td>
            </tr>
        ';
    }
?>