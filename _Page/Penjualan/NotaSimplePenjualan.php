<?php
    // Tampilkan nota sederhana sebagai halaman HTML; lebarnya mengikuti kertas printer dan ukuran hurufnya mengikuti lebar tersebut
    $KodeIzin  = 'Cetak Invoice';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiPenjualan.php";
    include "../../_Config/SettingGeneral.php";
    $DataPenjualan   = AmbilPenjualanWajib($Conn);
    $id_transaksi    = (int)$DataPenjualan['id_transaksi'];
    $AdalahPenjualan = $DataPenjualan['kategori_transaksi'] === 'Penjualan';
    $DaftarRincian   = AmbilRincianPenjualan($Conn, $id_transaksi);
    $DaftarRetur     = AmbilReturTerkait($Conn, $DataPenjualan);
    $PotongPiutang   = (int)array_sum(array_column($DaftarRetur, 'potong_piutang'));
    $Ppn             = AmbilPpn($Conn, $id_transaksi);
    $angka           = fn($nilai) => number_format((float)$nilai, 0, ',', '.');
    $baris           = fn($label, $nilai, $kelas = '') => '<div class="baris ' . $kelas . '"><span>' . Esc($label) . '</span><span>' . $nilai . '</span></div>';
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Penjualan', 'Cetak Nota Simple');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota <?php echo Esc($DataPenjualan['kode_transaksi']); ?></title>
    <link rel="stylesheet" href="NotaSimplePenjualan.css?v=<?php echo filemtime(__DIR__ . '/NotaSimplePenjualan.css'); ?>">
</head>
<body>
    <!-- Pengaturan cetak; tidak ikut tercetak -->
    <div class="pengaturan">
        <label for="ZoomNota">Zoom</label>
        <input type="range" id="ZoomNota" min="50" max="200" step="5" value="100">
        <output for="ZoomNota" id="NilaiZoomNota">100%</output>
        <button type="button" id="CetakNota">Cetak</button>
        <button type="button" id="TutupNota">Tutup</button>
        <small>Lebar nota mengikuti ukuran kertas pada printer. Atur zoom jika huruf terlalu besar atau kecil.</small>
    </div>
    <main class="nota">
        <header>
            <img src="../../<?php echo Esc($path_logo); ?>" alt="">
            <b class="besar"><?php echo Esc($title_page); ?></b>
            <div><?php echo nl2br(Esc($alamat_bisnis)); ?></div>
            <div><?php echo Esc($telepon_bisnis); ?></div>
        </header>
        <hr>
        <?php
            if (!$AdalahPenjualan) {
                echo '<div class="judul"><b>NOTA RETUR</b></div>';
            }
            echo $baris('No', Esc($DataPenjualan['kode_transaksi']));
            echo $baris('Tanggal', Esc(UtcKeLokal($DataPenjualan['datetime_transaksi'], 'd/m/Y H:i')));
            echo $baris('Kasir', Esc($DataPenjualan['CreateByName']));
            echo $baris('Member', Esc(trim((string)$DataPenjualan['nama_anggota']) ?: 'Umum'));
            if (!$AdalahPenjualan) {
                echo $baris('Penjualan', Esc($DaftarRetur[0]['kode_transaksi'] ?? '-'));
            }
        ?>
        <hr>
        <?php foreach ($DaftarRincian as $rincian) { ?>
            <div class="barang">
                <div><?php echo Esc($rincian['nama_barang']); ?></div>
                <?php
                    echo $baris(FormatAngka($rincian['qty']) . ' ' . $rincian['satuan'] . ' x ' . $angka($rincian['harga']), $angka($rincian['sub_total']));
                    if ($rincian['diskon_rp'] > 0) {
                        echo $baris('Diskon' . ($rincian['diskon_persen'] > 0 ? ' ' . (int)$rincian['diskon_persen'] . '%' : ''), '-' . $angka($rincian['diskon_rp']));
                    }
                ?>
            </div>
        <?php } ?>
        <hr>
        <?php
            if ($Ppn['rp'] > 0) {
                echo $baris('Subtotal', $angka($DataPenjualan['jumlah'] - $Ppn['rp']));
                echo $baris('PPN ' . FormatAngka($Ppn['persen']) . '%', $angka($Ppn['rp']));
            }
            echo $baris($AdalahPenjualan ? 'TOTAL' : 'NILAI RETUR', $angka($DataPenjualan['jumlah']), 'besar tebal');
            if (!$AdalahPenjualan && $PotongPiutang > 0) {
                echo $baris('Potong Piutang', $angka($PotongPiutang));
            }
            // Uang yang diserahkan hanya berbeda dari pembayaran jika ada kembalian
            if ($DataPenjualan['kembalian'] > 0) {
                echo $baris('Cash', $angka($DataPenjualan['cash']));
                echo $baris('Kembalian', $angka($DataPenjualan['kembalian']));
            } else {
                echo $baris($AdalahPenjualan ? 'Dibayar' : 'Uang Dikembalikan', $angka($DataPenjualan['pembayaran']));
            }
            if ($AdalahPenjualan && $PotongPiutang > 0) {
                echo $baris('Dipotong Retur', $angka($PotongPiutang));
            }
            if ($DataPenjualan['selisih'] > 0) {
                echo $baris($AdalahPenjualan ? 'Sisa Piutang' : 'Sisa Utang', $angka($DataPenjualan['selisih']), 'tebal');
                if (!empty($DataPenjualan['tanggal_tempo'])) {
                    echo $baris('Tanggal Tempo', Esc(TampilTanggal($DataPenjualan['tanggal_tempo'])));
                }
            }
        ?>
        <hr>
        <footer>Terima kasih</footer>
    </main>
    <script src="NotaSimplePenjualan.js?v=<?php echo filemtime(__DIR__ . '/NotaSimplePenjualan.js'); ?>"></script>
</body>
</html>
