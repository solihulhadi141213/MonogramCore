<?php
    // Validasi sesi dan izin membuka daftar pembelian
    $KodeIzin   = 'Daftar Pembelian';
    $KolomTabel = 10;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";

    // Menu opsi disusun hanya dari tindakan yang diizinkan
    $IjinDetail   = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Pembelian') === 'Ada';
    $IjinBayar    = IjinAksesSaya($Conn, $SessionIdAkses, 'Pembayaran Pembelian') === 'Ada';
    $IjinEdit     = IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Pembelian') === 'Ada';
    $IjinHapus    = IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Pembelian') === 'Ada';
    $IjinCetak    = IjinAksesSaya($Conn, $SessionIdAkses, 'Cetak Pembelian') === 'Ada';
    $IjinRetur    = IjinAksesSaya($Conn, $SessionIdAkses, 'Retur Pembelian') === 'Ada';
    $IjinSupplier = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Supplier') === 'Ada';

    // Teks yang dapat diklik untuk membuka modal detail
    $tautan = fn($modal, $id, $teks) => '<a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#' . $modal . '" data-id="' . (int)$id . '">' . $teks . '</a>';
    foreach (DataTabel($Conn, 't.*', SUMBER_PEMBELIAN, CARI_PEMBELIAN, 'id_transaksi', 10, SyaratPenjualan(KATEGORI_PEMBELIAN), URUTAN_PEMBELIAN) as $data) {
        $kode     = Esc($data['kode_transaksi']);
        $supplier = NamaSupplier($data);

        // Retur tidak dapat dibayar atau diedit, dan dihapus melalui tindakan yang berbeda
        $pembelian = $data['kategori_transaksi'] === 'Pembelian';
        $menu      = array_values(array_filter([
            $IjinDetail ? ['ModalDetailPembelian', 'bi-info-circle', 'Detail'] : null,
            $IjinCetak ? ['.cetak-nota-pembelian', 'bi-printer', 'Cetak Nota'] : null,
            $IjinBayar && $pembelian ? ['ModalPembayaranPembelian', 'bi-cash-stack', 'Pembayaran'] : null,
            $IjinEdit && $pembelian ? ['.buka-edit-pembelian', 'bi-pencil', 'Edit'] : null,
            $IjinHapus && $pembelian ? ['ModalHapusPembelian', 'bi-trash', 'Hapus'] : null,
            $IjinRetur && !$pembelian ? ['ModalHapusReturPembelian', 'bi-trash', 'Hapus'] : null
        ]));
        if ($IjinSupplier && !empty($data['id_supplier'])) {
            $supplier = $tautan('ModalDetailSupplier', $data['id_supplier'], $supplier);
        }
        $faktur = trim((string)$data['nomor_faktur']) === '' ? '' : '<br><small class="text-muted">Faktur ' . Esc($data['nomor_faktur']) . '</small>';
        $tempo  = $data['status'] !== 'Lunas' && !empty($data['tanggal_tempo']) ? '<br><small class="text-muted">Tempo ' . Esc(TampilTanggal($data['tanggal_tempo'])) . '</small>' : '';
        echo '
            <tr>
                <td align="center">' . $data['no'] . '</td>
                <td align="left" class="text-nowrap">' . ($IjinDetail ? $tautan('ModalDetailPembelian', $data['id_transaksi'], $kode) : $kode) . '</td>
                <td align="left">' . Esc(UtcKeLokal($data['datetime_transaksi'], 'd/m/Y H:i T')) . '</td>
                <td align="left">' . LabelKategoriPembelian($data['kategori_transaksi']) . '</td>
                <td align="left">' . $supplier . $faktur . '</td>
                <td align="right" class="text-nowrap">' . TampilJumlahKas($data['jumlah']) . '</td>
                <td align="right" class="text-nowrap">' . TampilJumlahKas($data['pembayaran']) . '</td>
                <td align="right" class="text-nowrap">' . TampilJumlahKas($data['selisih']) . '</td>
                <td align="left">' . LabelStatusOperasional($data) . $tempo . '</td>
                <td align="center">' . TombolOpsi($menu, (int)$data['id_transaksi']) . '</td>
            </tr>
        ';
    }
?>
