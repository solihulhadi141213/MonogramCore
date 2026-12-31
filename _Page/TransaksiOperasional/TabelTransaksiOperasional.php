<?php
    // Validasi sesi dan izin membuka daftar transaksi operasional
    $KodeIzin   = 'Daftar Transaksi Operasional';
    $KolomTabel = 7;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";

    // Menu opsi disusun hanya dari tindakan yang diizinkan
    $menu            = [];
    $IjinDetail      = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Transaksi Operasional') === 'Ada';
    $IjinDetailBiaya = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Biaya Operasional') === 'Ada';
    if ($IjinDetail) {
        $menu[] = ['ModalDetailTransaksiOperasional', 'bi-info-circle', 'Detail'];
    }
    foreach (['Edit' => ['ModalEditTransaksiOperasional', 'bi-pencil'], 'Hapus' => ['ModalHapusTransaksiOperasional', 'bi-trash'], 'Pembayaran' => ['ModalPembayaranOperasional', 'bi-cash-stack']] as $label => [$modal, $ikon]) {
        if (IjinAksesSaya($Conn, $SessionIdAkses, $label . ' Transaksi Operasional') === 'Ada') {
            $menu[] = [$modal, $ikon, $label];
        }
    }

    // Teks yang dapat diklik untuk membuka modal detail
    $tautan = fn($modal, $id, $teks) => '<a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#' . $modal . '" data-id="' . (int)$id . '">' . $teks . '</a>';
    foreach (DataTabel($Conn, 't.*', SUMBER_OPERASIONAL, CARI_OPERASIONAL, 'id_transaksi', 7, SyaratOperasional($Conn), URUTAN_OPERASIONAL) as $data) {
        $kode  = Esc($data['kode_transaksi']);
        $biaya = Esc($data['nama_biaya_operasional']);
        if (empty($data['id_biaya_operasional'])) {
            $biaya .= '<br><small class="text-muted">Data biaya sudah dihapus</small>';
        } elseif ($IjinDetailBiaya) {
            $biaya = $tautan('ModalDetailBiayaOperasional', $data['id_biaya_operasional'], $biaya);
        }
        $tempo = $data['status'] === 'Utang' && !empty($data['tanggal_tempo']) ? '<br><small class="text-muted">Tempo ' . Esc(TampilTanggal($data['tanggal_tempo'])) . '</small>' : '';
        echo '
            <tr>
                <td align="center">' . $data['no'] . '</td>
                <td align="left">' . ($IjinDetail ? $tautan('ModalDetailTransaksiOperasional', $data['id_transaksi'], $kode) : $kode) . '</td>
                <td align="left">' . Esc(UtcKeLokal($data['datetime_transaksi'], 'd/m/Y H:i T')) . '</td>
                <td align="left">' . $biaya . '</td>
                <td align="right" class="text-nowrap">' . TampilJumlahKas($data['jumlah']) . '</td>
                <td align="left">' . LabelStatusOperasional($data) . $tempo . '</td>
                <td align="center">' . TombolOpsi($menu, (int)$data['id_transaksi']) . '</td>
            </tr>
        ';
    }
?>
