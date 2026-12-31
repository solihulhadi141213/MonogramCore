<?php
    // Validasi sesi, izin, token CSRF, dan keberadaan data
    $KodeIzin  = 'Detail Mutasi Kas';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiMutasiKas.php";
    require "../../vendor/autoload.php";
    $DataMutasi = AmbilMutasiWajib($Conn);
    $waktu      = fn($nilai) => Esc(UtcKeLokal($nilai, 'd/m/Y H:i T'));
    $rupiah     = fn($nilai) => strip_tags(TampilJumlahKas($nilai));
    $baris      = fn($label, $nilai) => '<tr><td class="label">' . $label . '</td><td>' . $nilai . '</td></tr>';
    $Judul      = $DataMutasi['kategori_transaksi'] === 'Saldo Awal' ? 'Bukti Saldo Awal Kas' : 'Bukti Mutasi Kas';

    // Informasi transaksi
    $html = '<table>' . $baris('Kode', Esc($DataMutasi['kode_transaksi'])) . $baris('Tanggal', $waktu($DataMutasi['datetime_transaksi']));
    if ($DataMutasi['kategori_transaksi'] !== 'Saldo Awal') {
        $html .= $baris('Kas Asal', Esc($DataMutasi['nama_kas_asal']));
    }
    $html .= $baris('Kas Tujuan', Esc($DataMutasi['nama_kas_tujuan'])) . $baris('Nominal', $rupiah($DataMutasi['jumlah']));
    if ($DataMutasi['kategori_transaksi'] !== 'Saldo Awal') {
        $html .= $baris('Biaya Transfer', $rupiah($DataMutasi['biaya'])) . $baris('Metode Pembayaran', Esc($DataMutasi['metode']));
    }
    $html .= $baris('Status', Esc($DataMutasi['status'])) . '</table>';

    // Catatan uang keluar dan masuk
    $html .= '<h2>Transaksi Kas</h2><table class="kas"><tr><th>Kas</th><th>Arah</th><th>Keterangan</th><th class="angka">Nominal</th></tr>';
    foreach (AmbilCatatanKas($Conn, $DataMutasi['id_transaksi']) as $catatan) {
        $html .= '<tr><td>' . Esc($catatan['nama_kas']) . '</td><td>' . Esc($catatan['arah_kas']) . '</td><td>' . Esc($catatan['keterangan'] ?? '-') . '</td><td class="angka">' . $rupiah($catatan['nominal']) . '</td></tr>';
    }
    $html .= '</table><h2>Pencatatan</h2><table>' . $baris('Dibuat Oleh', Esc($DataMutasi['CreateByName']) . ', ' . $waktu($DataMutasi['CreateAt']));
    if (!empty($DataMutasi['UpdateByName'])) {
        $html .= $baris('Diubah Oleh', Esc($DataMutasi['UpdateByName']) . ', ' . $waktu($DataMutasi['UpdateAt']));
    }
    $html .= '</table>';

    try {
        $pdf = SusunPdfTransaksi($Conn, $Judul, $DataMutasi['kode_transaksi'], $html);
    } catch (Throwable $e) {
        PesanErrorServer('Cetak mutasi kas', $e);
    }

    // Catat log lalu tampilkan PDF pada tab baru
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Mutasi Kas', 'Cetak Mutasi Kas');
    KirimPdf($pdf, $DataMutasi['kode_transaksi']);
?>
