<?php
    // Validasi sesi dan izin membuka daftar penjualan
    $KodeIzin   = 'Daftar Penjualan';
    $KolomTabel = 10;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";

    // Menu opsi disusun hanya dari tindakan yang diizinkan
    $IjinDetail  = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Penjualan') === 'Ada';
    $IjinAnggota = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Member') === 'Ada';
    $IjinCetak   = IjinAksesSaya($Conn, $SessionIdAkses, 'Cetak Invoice') === 'Ada';
    $IjinBayar   = IjinAksesSaya($Conn, $SessionIdAkses, 'Pembayaran Penjualan') === 'Ada';
    $IjinEdit    = IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Penjualan') === 'Ada';
    $IjinRetur   = IjinAksesSaya($Conn, $SessionIdAkses, 'Retur Penjualan') === 'Ada';
    $IjinHapus   = IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Penjualan') === 'Ada';

    // Teks yang dapat diklik untuk membuka modal detail
    $tautan = fn($modal, $id, $teks) => '<a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#' . $modal . '" data-id="' . (int)$id . '">' . $teks . '</a>';
    foreach (DataTabel($Conn, 't.*', SUMBER_PENJUALAN, CARI_PENJUALAN, 'id_transaksi', 10, SyaratPenjualan(), URUTAN_PENJUALAN) as $data) {
        $kode   = Esc($data['kode_transaksi']);
        $member = NamaMember($data);

        // Retur tidak dapat diedit, dan dihapus melalui tindakan yang berbeda
        $penjualan = $data['kategori_transaksi'] === 'Penjualan';
        $menu      = array_values(array_filter([
            $IjinDetail ? ['ModalDetailPenjualan', 'bi-info-circle', 'Detail'] : null,
            $IjinCetak ? ['.cetak-nota-simple', 'bi-receipt', 'Nota Simple'] : null,
            $IjinCetak ? ['.cetak-nota-besar', 'bi-printer', 'Nota Besar'] : null,
            $IjinBayar ? ['ModalPembayaranPenjualan', 'bi-cash-stack', 'Pembayaran'] : null,
            $IjinEdit && $penjualan ? ['.buka-edit-penjualan', 'bi-pencil', 'Edit'] : null,
            $IjinHapus && $penjualan ? ['ModalHapusPenjualan', 'bi-trash', 'Hapus'] : null,
            $IjinRetur && !$penjualan ? ['ModalHapusReturPenjualan', 'bi-trash', 'Hapus'] : null
        ]));
        if ($IjinAnggota && !empty($data['id_anggota'])) {
            $member = $tautan('ModalDetailAnggota', $data['id_anggota'], $member);
        }
        $tempo = $data['status'] !== 'Lunas' && !empty($data['tanggal_tempo']) ? '<br><small class="text-muted">Tempo ' . Esc(TampilTanggal($data['tanggal_tempo'])) . '</small>' : '';
        echo '
            <tr>
                <td align="center">' . $data['no'] . '</td>
                <td align="left" class="text-nowrap">' . ($IjinDetail ? $tautan('ModalDetailPenjualan', $data['id_transaksi'], $kode) : $kode) . '</td>
                <td align="left">' . Esc(UtcKeLokal($data['datetime_transaksi'], 'd/m/Y H:i T')) . '</td>
                <td align="left">' . LabelKategoriPenjualan($data['kategori_transaksi']) . '</td>
                <td align="left">' . $member . '</td>
                <td align="right" class="text-nowrap">' . TampilJumlahKas($data['jumlah']) . '</td>
                <td align="right" class="text-nowrap">' . TampilJumlahKas($data['pembayaran']) . '</td>
                <td align="right" class="text-nowrap">' . TampilJumlahKas($data['selisih']) . '</td>
                <td align="left">' . LabelStatusOperasional($data) . $tempo . '</td>
                <td align="center">' . TombolOpsi($menu, (int)$data['id_transaksi']) . '</td>
            </tr>
        ';
    }
?>
