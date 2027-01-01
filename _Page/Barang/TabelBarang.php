<?php
    // Validasi sesi dan izin membuka daftar barang
    $KodeIzin   = 'Daftar Master Barang';
    $KolomTabel = 9;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiBarang.php";

    // Kolom harga pokok hanya untuk pengguna yang berizin
    $IjinHarga  = IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') === 'Ada';
    $KolomTabel = $IjinHarga ? 9 : 8;

    // Menu opsi disusun hanya dari tindakan yang diizinkan
    $menu       = [];
    $IjinDetail = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Barang') === 'Ada';
    if ($IjinDetail) {
        $menu[] = ['ModalDetailBarang', 'bi-info-circle', 'Detail'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Riwayat Barang') === 'Ada') {
        $menu[] = ['ModalRiwayat', 'bi-clock-history', 'Riwayat Transaksi'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Barang') === 'Ada') {
        $menu[] = ['ModalEditBarang', 'bi-pencil', 'Edit'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Barang') === 'Ada') {
        $menu[] = ['ModalHapusBarang', 'bi-x', 'Hapus'];
    }

    $IjinLabel = IjinAksesSaya($Conn, $SessionIdAkses, 'Cetak Label Barang') === 'Ada';
    if ($IjinLabel) {
        $menu[] = ['ModalCetakLabel', 'bi-upc-scan', 'Cetak Label'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Daftar Kode Batch') === 'Ada') {
        $menu[] = ['ModalBatchBarang', 'bi-calendar-check', 'Kode Batch'];
    }

    // Filter kondisi memakai syarat yang sama dengan notifikasi
    $pilihan = ['menipis' => 'stok_menipis', 'tanpa_harga' => 'tanpa_harga'][is_string($_POST['stok'] ?? null) ? $_POST['stok'] : ''] ?? '';
    $kondisi = $pilihan === '' ? '' : SyaratPerhatian($pilihan);
    $select  = 't.id_barang, t.kode_barang, t.nama_barang, t.kategori_barang, t.satuan_barang, t.stok_barang, t.stok_minimum, ' . ($IjinHarga ? 't.harga_beli, ' : '')
        . '(SELECT f.file_foto FROM barang_foto f WHERE f.id_barang = t.id_barang ORDER BY f.id_barang_foto ASC LIMIT 1) AS file_foto';
    foreach (DataTabel($Conn, $select, 'barang', ['kode_barang', 'nama_barang', 'kategori_barang', 'satuan_barang'], 'id_barang', $KolomTabel, $kondisi, ['stok_barang']) as $data) {
        $id   = (int)$data['id_barang'];
        $nama = Esc($data['nama_barang']);
        if ($IjinDetail) {
            $nama = '<a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalDetailBarang" data-id="' . $id . '">' . $nama . '</a>';
        }
        // Kode barang membuka modal cetak label barcode
        $kode = Esc($data['kode_barang']);
        if ($IjinLabel) {
            $kode = '<a href="javascript:void(0);" class="text-info" data-bs-toggle="modal" data-bs-target="#ModalCetakLabel" data-id="' . $id . '" title="Cetak Label Barcode">' . $kode . '</a>';
        }
        $foto = empty($data['file_foto'])
            ? '<span class="foto-barang-kecil"><i class="bi bi-image" aria-hidden="true"></i></span>'
            : '<img src="' . UrlFotoBarang($data['file_foto']) . '" alt="" loading="lazy" class="foto-barang-kecil">';
        $harga = $IjinHarga ? '<td align="right" class="text-nowrap">' . ($data['harga_beli'] === null ? '-' : TampilRupiah($data['harga_beli'])) . '</td>' : '';
        echo '
            <tr>
                <td align="center">' . $data['no'] . '</td>
                <td align="center">' . $foto . '</td>
                <td align="left">' . $nama . LabelStok($data) . '</td>
                <td align="left">' . $kode . '</td>
                <td align="left">' . Esc($data['kategori_barang']) . '</td>
                <td align="right">' . FormatAngka($data['stok_barang']) . '</td>
                <td align="left">' . Esc($data['satuan_barang']) . '</td>
                ' . $harga . '
                <td align="center">' . TombolOpsi($menu, $id) . '</td>
            </tr>
        ';
    }
?>
