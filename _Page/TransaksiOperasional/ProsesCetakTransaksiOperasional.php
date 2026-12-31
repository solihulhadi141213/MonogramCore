<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Detail Transaksi Operasional';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    require "../../vendor/autoload.php";
    $DataTransaksi = AmbilOperasionalWajib($Conn);
    $id_transaksi  = (int)$DataTransaksi['id_transaksi'];
    $waktu         = fn($nilai) => Esc(UtcKeLokal($nilai, 'd/m/Y H:i T'));
    $rupiah        = fn($nilai) => strip_tags(TampilJumlahKas($nilai));
    $baris         = fn($label, $nilai) => '<tr><td class="label">' . $label . '</td><td>' . $nilai . '</td></tr>';
    $keterangan    = trim((string)$DataTransaksi['keterangan']);

    // Informasi transaksi
    $html = '<table>' . $baris('Kode', Esc($DataTransaksi['kode_transaksi'])) . $baris('Tanggal', $waktu($DataTransaksi['datetime_transaksi']))
        . $baris('Biaya Operasional', Esc($DataTransaksi['nama_biaya_operasional']));
    if (trim((string)$DataTransaksi['nama_supplier']) !== '') {
        $html .= $baris('Supplier / Vendor', Esc($DataTransaksi['nama_supplier']));
    }
    if ($keterangan !== '') {
        $html .= $baris('Keterangan', nl2br(Esc($keterangan)));
    }

    // Rincian transaksi beserta totalnya
    $html .= '</table><h2>Rincian Transaksi</h2><table class="kas"><tr><th>No</th><th>Rincian</th><th class="angka">Harga</th><th class="angka">QTY</th><th class="angka">Diskon</th><th class="angka">Total</th></tr>';
    foreach (AmbilRincianOperasional($Conn, $id_transaksi) as $i => $rincian) {
        $html .= '<tr><td>' . ($i + 1) . '</td><td>' . Esc($rincian['rincian']) . '</td><td class="angka">' . $rupiah($rincian['harga']) . '</td><td class="angka">' . FormatAngka($rincian['qty']) . '</td><td class="angka">' . $rupiah($rincian['diskon']) . '</td><td class="angka">' . $rupiah($rincian['total']) . '</td></tr>';
    }
    $html .= '<tr><td colspan="5" class="angka"><b>Total Transaksi</b></td><td class="angka"><b>' . $rupiah($DataTransaksi['jumlah']) . '</b></td></tr></table>';

    // Seluruh pembayaran
    $html       .= '<h2>Pembayaran</h2>';
    $DaftarBayar = AmbilPembayaranOperasional($Conn, $id_transaksi);
    if (empty($DaftarBayar)) {
        $html .= '<p>Belum ada pembayaran.</p>';
    } else {
        $html .= '<table class="kas"><tr><th>Tanggal</th><th>Metode</th><th>Kas</th><th class="angka">Nominal</th></tr>';
        foreach ($DaftarBayar as $bayar) {
            $html .= '<tr><td>' . $waktu($bayar['datetime_pembayaran']) . '</td><td>' . Esc($bayar['metode'] ?? '-') . '</td><td>' . Esc($bayar['nama_kas'] ?? '-') . '</td><td class="angka">' . $rupiah($bayar['nominal']) . '</td></tr>';
        }
        $html .= '</table>';
    }

    // Ringkasan tagihan
    $html .= '<br><table>' . $baris('Sudah Dibayar', $rupiah($DataTransaksi['pembayaran']));
    if ($DataTransaksi['kembalian'] > 0) {
        $html .= $baris('Uang Diserahkan', $rupiah($DataTransaksi['cash'])) . $baris('Kembalian', $rupiah($DataTransaksi['kembalian']));
    }
    $html .= $baris('Sisa Utang', $rupiah($DataTransaksi['selisih'])) . $baris('Status', '<b>' . Esc($DataTransaksi['status']) . '</b>');
    if ($DataTransaksi['status'] === 'Utang' && !empty($DataTransaksi['tanggal_tempo'])) {
        $html .= $baris('Tanggal Tempo', Esc(TampilTanggal($DataTransaksi['tanggal_tempo'])));
    }

    // Pencatat dan perubahan terakhir
    $html .= '</table><h2>Pencatatan</h2><table>' . $baris('Dibuat Oleh', Esc($DataTransaksi['CreateByName']) . ', ' . $waktu($DataTransaksi['CreateAt']));
    if (!empty($DataTransaksi['UpdateByName'])) {
        $html .= $baris('Diubah Oleh', Esc($DataTransaksi['UpdateByName']) . ', ' . $waktu($DataTransaksi['UpdateAt']));
    }
    $html .= '</table>';

    try {
        $pdf = SusunPdfTransaksi($Conn, 'Bukti Transaksi Operasional', $DataTransaksi['kode_transaksi'], $html);
    } catch (Throwable $e) {
        PesanErrorServer('Cetak transaksi operasional', $e);
    }

    // Catat log lalu tampilkan PDF pada tab baru
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Transaksi Operasional', 'Cetak Transaksi Operasional');
    KirimPdf($pdf, $DataTransaksi['kode_transaksi']);
?>
