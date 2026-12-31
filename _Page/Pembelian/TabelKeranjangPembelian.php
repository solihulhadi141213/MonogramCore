<?php
    // Hitung ulang keranjang lalu kirim baris tabel beserta totalnya; kegagalan validasi dikirim sebagai HTML
    $KodeIzin = empty($_POST['id_transaksi']) ? 'Tambah Pembelian' : 'Edit Pembelian';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiKeranjangPembelian.php";
    $konteks   = AmbilKonteksPembelian($Conn);
    $keranjang = HitungKeranjangBeli($Conn, AmbilKeranjang($Conn, $SessionIdAkses, IdDraft($konteks), false, 'Pembelian'), $konteks, IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') === 'Ada');
    $faktur    = FakturSudahAda($Conn, $konteks);

    // Susun baris tabel; baris yang tidak dapat disimpan atau perlu diperiksa diberi keterangan
    $html = '';
    foreach ($keranjang['baris'] as $i => $baris) {
        $id    = (int)$baris['id_transaksi_bulk'];
        $html .= '
            <tr' . ($baris['galat'] === '' ? '' : ' class="table-danger"') . '>
                <td align="center">' . ($i + 1) . '</td>
                <td align="left">' . Esc($baris['kode_barang']) . '</td>
                <td align="left">' . Esc($baris['nama_barang'])
                    . ($baris['nama_batch'] === '' ? '' : '<br><small class="text-muted">Batch ' . Esc($baris['nama_batch']) . ($baris['batch_baru'] ? ' (baru, kedaluwarsa ' . TampilTanggal($baris['expired_date']) . ')' : '') . '</small>')
                    . ($baris['galat'] === '' ? '' : '<br><small class="text-danger">' . Esc($baris['galat']) . '</small>')
                    . ($baris['peringatan'] === '' ? '' : '<br><small class="text-warning-emphasis"><i class="bi bi-exclamation-triangle"></i> ' . Esc($baris['peringatan']) . '</small>') . '</td>
                <td align="right" class="text-nowrap">' . TampilJumlahKas($baris['harga']) . '</td>
                <td align="right" class="text-nowrap">' . FormatAngka($baris['qty']) . ' ' . Esc($baris['satuan']) . '</td>
                <td align="right" class="text-nowrap">' . TampilJumlahKas($baris['sub_total']) . '</td>
                <td align="right" class="text-nowrap">' . TampilJumlahKas($baris['diskon_rp']) . ($baris['diskon_persen'] > 0 ? '<br><small class="text-muted">' . (int)$baris['diskon_persen'] . '%</small>' : '') . '</td>
                <td align="right" class="text-nowrap">' . TampilJumlahKas($baris['total']) . '</td>
                <td align="center" class="text-nowrap">' . ($id === 0 ? '<small class="text-muted">Barang sudah dihapus</small>' : '
                    <button type="button" class="btn btn-sm btn-outline-secondary btn-floating me-1 edit-rincian-pembelian" data-id="' . $id . '" title="Edit Rincian"><i class="bi bi-pencil"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-floating hapus-rincian-pembelian" data-id="' . $id . '" title="Hapus Rincian"><i class="bi bi-trash"></i></button>') . '
                </td>
            </tr>
        ';
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'html'   => $html === '' ? '<tr><td colspan="9" class="text-center text-muted">Belum ada rincian. Scan kode barang atau klik Tambah Rincian.</td></tr>' : $html,
        'baris'  => count($keranjang['baris']),
        'total'  => $keranjang['total'],
        'ppn'    => $keranjang['ppn_rp'],
        'jumlah' => $keranjang['jumlah'],
        'galat'  => count($keranjang['galat']) > 0,
        'faktur' => $faktur === null ? '' : 'Nomor faktur ini sudah tercatat untuk supplier yang sama pada transaksi ' . $faktur . '. Pastikan pembelian tidak dicatat dua kali.',
        'waktu'  => UtcKeLokal($konteks['waktu'], 'Y-m-d\TH:i')
    ], JSON_INVALID_UTF8_SUBSTITUTE);
?>
