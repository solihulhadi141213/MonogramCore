<?php
    // Validasi izin, token CSRF, dan keberadaan data, lalu susun nota lengkap berukuran A4 sebagai PDF
    $KodeIzin  = 'Cetak Pembelian';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPembelian.php";
    require "../../vendor/autoload.php";
    $DataPembelian   = AmbilPembelianWajib($Conn);
    $id_transaksi    = (int)$DataPembelian['id_transaksi'];
    $AdalahPembelian = $DataPembelian['kategori_transaksi'] === 'Pembelian';
    $DaftarRetur     = AmbilReturTerkait($Conn, $DataPembelian);
    $PotongUtang     = (int)array_sum(array_column($DaftarRetur, 'potong_piutang'));
    $Ppn             = AmbilPpn($Conn, $id_transaksi);
    $waktu           = fn($nilai) => Esc(UtcKeLokal($nilai, 'd/m/Y H:i T'));
    $rupiah          = fn($nilai) => strip_tags(TampilJumlahKas($nilai));
    $baris           = fn($label, $nilai) => '<tr><td class="label">' . $label . '</td><td>' . $nilai . '</td></tr>';
    $keterangan      = trim((string)$DataPembelian['keterangan']);

    // Informasi transaksi
    $html = '<table>' . $baris('Kode', Esc($DataPembelian['kode_transaksi'])) . $baris('Tanggal', $waktu($DataPembelian['datetime_transaksi']))
        . $baris('Supplier', Esc(trim((string)$DataPembelian['nama_supplier']) ?: '-'));
    if (trim((string)$DataPembelian['nomor_faktur']) !== '') {
        $html .= $baris('Nomor Faktur', Esc($DataPembelian['nomor_faktur']));
    }
    $html .= $baris('Dicatat Oleh', Esc($DataPembelian['CreateByName']));
    if (!$AdalahPembelian && !empty($DaftarRetur)) {
        $html .= $baris('Pembelian Asal', Esc($DaftarRetur[0]['kode_transaksi']));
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
        $html .= '<tr><td colspan="6" class="angka">Subtotal</td><td class="angka">' . $rupiah($DataPembelian['jumlah'] - $Ppn['rp']) . '</td></tr>'
            . '<tr><td colspan="6" class="angka">PPN ' . FormatAngka($Ppn['persen']) . '%</td><td class="angka">' . $rupiah($Ppn['rp']) . '</td></tr>';
    }
    $html .= '<tr><td colspan="6" class="angka"><b>' . ($AdalahPembelian ? 'Total Tagihan' : 'Nilai Retur') . '</b></td><td class="angka"><b>' . $rupiah($DataPembelian['jumlah']) . '</b></td></tr></table>';

    // Seluruh pembayaran; kas tidak dicantumkan karena nota dapat diberikan kepada supplier
    $DaftarBayar = AmbilPembayaranOperasional($Conn, $id_transaksi);
    if (!empty($DaftarBayar)) {
        $html .= '<h2>' . ($AdalahPembelian ? 'Pembayaran' : 'Penerimaan Uang') . '</h2><table class="kas"><tr><th>Tanggal</th><th>Metode</th><th class="angka">Nominal</th></tr>';
        foreach ($DaftarBayar as $bayar) {
            $html .= '<tr><td>' . $waktu($bayar['datetime_pembayaran']) . '</td><td>' . Esc($bayar['metode'] ?? '-') . '</td><td class="angka">' . $rupiah($bayar['nominal']) . '</td></tr>';
        }
        $html .= '</table>';
    }

    // Retur yang mengurangi pembelian ini
    if ($AdalahPembelian && !empty($DaftarRetur)) {
        $html .= '<h2>Retur</h2><table class="kas"><tr><th>Tanggal</th><th>Kode</th><th>Barang</th><th class="angka">Nilai</th></tr>';
        foreach ($DaftarRetur as $retur) {
            $html .= '<tr><td>' . $waktu($retur['datetime_transaksi']) . '</td><td>' . Esc($retur['kode_transaksi']) . '</td><td>' . Esc($retur['nama_barang']) . ' ' . FormatAngka($retur['qty']) . ' ' . Esc($retur['satuan']) . '</td><td class="angka">' . $rupiah($retur['jumlah']) . '</td></tr>';
        }
        $html .= '</table>';
    }

    // Ringkasan tagihan
    $html .= '<br><table>' . $baris($AdalahPembelian ? 'Sudah Dibayar' : 'Uang Diterima', $rupiah($DataPembelian['pembayaran']));
    if ($PotongUtang > 0) {
        $html .= $baris($AdalahPembelian ? 'Dipotong Retur' : 'Potong Utang', $rupiah($PotongUtang));
    }
    if ($DataPembelian['kembalian'] > 0) {
        $html .= $baris('Cash', $rupiah($DataPembelian['cash'])) . $baris('Kembalian', $rupiah($DataPembelian['kembalian']));
    }
    if ($AdalahPembelian) {
        $html .= $baris('Sisa Utang', $rupiah($DataPembelian['selisih']));
    }
    $html .= $baris('Status', '<b>' . Esc($DataPembelian['status']) . '</b>');
    if ($DataPembelian['status'] !== 'Lunas' && !empty($DataPembelian['tanggal_tempo'])) {
        $html .= $baris('Tanggal Tempo', Esc(TampilTanggal($DataPembelian['tanggal_tempo'])));
    }
    $html .= '</table>';

    try {
        $pdf = SusunPdfTransaksi($Conn, $AdalahPembelian ? 'Nota Pembelian' : 'Nota Retur Pembelian', $DataPembelian['kode_transaksi'], $html);
    } catch (Throwable $e) {
        PesanErrorServer('Nota pembelian', $e);
    }

    // Catat log lalu tampilkan PDF pada tab baru
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Pembelian', 'Cetak Nota Pembelian');
    KirimPdf($pdf, $DataPembelian['kode_transaksi']);
?>
