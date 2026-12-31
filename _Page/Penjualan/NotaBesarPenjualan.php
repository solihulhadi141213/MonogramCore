<?php
    // Validasi izin, token CSRF, dan keberadaan data, lalu susun nota lengkap berukuran A4 sebagai PDF
    $KodeIzin  = 'Cetak Invoice';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    require "../../vendor/autoload.php";
    $DataPenjualan   = AmbilPenjualanWajib($Conn);
    $id_transaksi    = (int)$DataPenjualan['id_transaksi'];
    $AdalahPenjualan = $DataPenjualan['kategori_transaksi'] === 'Penjualan';
    $DaftarRetur     = AmbilReturTerkait($Conn, $DataPenjualan);
    $PotongPiutang   = (int)array_sum(array_column($DaftarRetur, 'potong_piutang'));
    $Ppn             = AmbilPpn($Conn, $id_transaksi);
    $waktu           = fn($nilai) => Esc(UtcKeLokal($nilai, 'd/m/Y H:i T'));
    $rupiah          = fn($nilai) => strip_tags(TampilJumlahKas($nilai));
    $baris           = fn($label, $nilai) => '<tr><td class="label">' . $label . '</td><td>' . $nilai . '</td></tr>';
    $keterangan      = trim((string)$DataPenjualan['keterangan']);

    // Informasi transaksi
    $html = '<table>' . $baris('Kode', Esc($DataPenjualan['kode_transaksi'])) . $baris('Tanggal', $waktu($DataPenjualan['datetime_transaksi']))
        . $baris('Member', Esc(trim((string)$DataPenjualan['nama_anggota']) ?: 'Umum')) . $baris('Kasir', Esc($DataPenjualan['CreateByName']));
    if (!$AdalahPenjualan && !empty($DaftarRetur)) {
        $html .= $baris('Penjualan Asal', Esc($DaftarRetur[0]['kode_transaksi'])) . $baris('Kondisi Barang', Esc($DaftarRetur[0]['kondisi_barang']));
    }
    if ($keterangan !== '') {
        $html .= $baris('Keterangan', nl2br(Esc($keterangan)));
    }

    // Rincian barang beserta PPN dan totalnya
    $html .= '</table><h2>Rincian Barang</h2><table class="kas"><tr><th>No</th><th>Kode</th><th>Nama Barang</th><th class="angka">Harga</th><th class="angka">QTY</th><th class="angka">Diskon</th><th class="angka">Jumlah</th></tr>';
    foreach (AmbilRincianPenjualan($Conn, $id_transaksi) as $i => $rincian) {
        $html .= '<tr><td>' . ($i + 1) . '</td><td>' . Esc($rincian['kode_barang'] ?? '-') . '</td><td>' . Esc($rincian['nama_barang']) . ($rincian['no_batch'] === null ? '' : '<br><small>Batch ' . Esc($rincian['no_batch']) . '</small>')
            . '</td><td class="angka">' . $rupiah($rincian['harga']) . '</td><td class="angka">' . FormatAngka($rincian['qty']) . ' ' . Esc($rincian['satuan']) . '</td><td class="angka">' . $rupiah($rincian['diskon_rp']) . '</td><td class="angka">' . $rupiah($rincian['total']) . '</td></tr>';
    }
    if ($Ppn['rp'] > 0) {
        $html .= '<tr><td colspan="6" class="angka">Subtotal</td><td class="angka">' . $rupiah($DataPenjualan['jumlah'] - $Ppn['rp']) . '</td></tr>'
            . '<tr><td colspan="6" class="angka">PPN ' . FormatAngka($Ppn['persen']) . '%</td><td class="angka">' . $rupiah($Ppn['rp']) . '</td></tr>';
    }
    $html .= '<tr><td colspan="6" class="angka"><b>' . ($AdalahPenjualan ? 'Total Tagihan' : 'Nilai Retur') . '</b></td><td class="angka"><b>' . $rupiah($DataPenjualan['jumlah']) . '</b></td></tr></table>';

    // Seluruh pembayaran; kas tidak dicantumkan karena nota diberikan kepada pembeli
    $DaftarBayar = AmbilPembayaranOperasional($Conn, $id_transaksi);
    if (!empty($DaftarBayar)) {
        $html .= '<h2>' . ($AdalahPenjualan ? 'Pembayaran' : 'Pengembalian Uang') . '</h2><table class="kas"><tr><th>Tanggal</th><th>Metode</th><th class="angka">Nominal</th></tr>';
        foreach ($DaftarBayar as $bayar) {
            $html .= '<tr><td>' . $waktu($bayar['datetime_pembayaran']) . '</td><td>' . Esc($bayar['metode'] ?? '-') . '</td><td class="angka">' . $rupiah($bayar['nominal']) . '</td></tr>';
        }
        $html .= '</table>';
    }

    // Retur yang mengurangi penjualan ini
    if ($AdalahPenjualan && !empty($DaftarRetur)) {
        $html .= '<h2>Retur</h2><table class="kas"><tr><th>Tanggal</th><th>Kode</th><th>Barang</th><th class="angka">Nilai</th></tr>';
        foreach ($DaftarRetur as $retur) {
            $html .= '<tr><td>' . $waktu($retur['datetime_transaksi']) . '</td><td>' . Esc($retur['kode_transaksi']) . '</td><td>' . Esc($retur['nama_barang']) . ' ' . FormatAngka($retur['qty']) . ' ' . Esc($retur['satuan']) . '</td><td class="angka">' . $rupiah($retur['jumlah']) . '</td></tr>';
        }
        $html .= '</table>';
    }

    // Ringkasan tagihan
    $html .= '<br><table>' . $baris($AdalahPenjualan ? 'Sudah Dibayar' : 'Uang Dikembalikan', $rupiah($DataPenjualan['pembayaran']));
    if ($PotongPiutang > 0) {
        $html .= $baris($AdalahPenjualan ? 'Dipotong Retur' : 'Potong Piutang', $rupiah($PotongPiutang));
    }
    if ($DataPenjualan['kembalian'] > 0) {
        $html .= $baris('Cash', $rupiah($DataPenjualan['cash'])) . $baris('Kembalian', $rupiah($DataPenjualan['kembalian']));
    }
    $html .= $baris($AdalahPenjualan ? 'Sisa Piutang' : 'Sisa Utang', $rupiah($DataPenjualan['selisih'])) . $baris('Status', '<b>' . Esc($DataPenjualan['status']) . '</b>');
    if ($DataPenjualan['status'] !== 'Lunas' && !empty($DataPenjualan['tanggal_tempo'])) {
        $html .= $baris('Tanggal Tempo', Esc(TampilTanggal($DataPenjualan['tanggal_tempo'])));
    }
    $html .= '</table>';

    try {
        $pdf = SusunPdfTransaksi($Conn, $AdalahPenjualan ? 'Nota Penjualan' : 'Nota Retur Penjualan', $DataPenjualan['kode_transaksi'], $html);
    } catch (Throwable $e) {
        PesanErrorServer('Nota besar penjualan', $e);
    }

    // Catat log lalu tampilkan PDF pada tab baru
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Penjualan', 'Cetak Nota Besar');
    KirimPdf($pdf, $DataPenjualan['kode_transaksi']);
?>
