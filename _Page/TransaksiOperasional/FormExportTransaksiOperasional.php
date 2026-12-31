<?php
    // Validasi izin lalu tampilkan ringkasan data yang akan diekspor sesuai filter tabel
    $KodeIzin = 'Export Transaksi Operasional';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiTransaksiOperasional.php";
    $JumlahData = (int)$Conn->query("SELECT COUNT(*) AS jumlah FROM (SELECT t.id_transaksi " . QueryExportOperasional($Conn) . ") data")->fetch_assoc()['jumlah'];
    if ($JumlahData === 0) {
        PesanGagal('Tidak ada transaksi operasional yang sesuai dengan filter.');
    }

    // Filter diteruskan ke proses export
    foreach (['id_biaya_operasional', 'status', 'dari', 'sampai', 'keyword', 'OrderBy', 'ShortBy'] as $nama) {
        $filter[$nama] = is_string($_POST[$nama] ?? null) ? trim($_POST[$nama]) : '';
        echo '<input type="hidden" name="' . $nama . '" value="' . Esc($filter[$nama]) . '">';
    }
    $tanggal = fn($nilai) => BacaTanggal($nilai) === null ? '...' : TampilTanggal($nilai);
    BarisDetail('Jumlah Data', number_format($JumlahData, 0, ',', '.') . ' transaksi');
    BarisDetail('Biaya Operasional', $filter['id_biaya_operasional'] === '' ? 'Semua' : Esc(AmbilBaris($Conn, 'biaya_operasional', 'id_biaya_operasional', $filter['id_biaya_operasional'])['nama_biaya_operasional'] ?? '-'));
    BarisDetail('Status', Esc(STATUS_OPERASIONAL[$filter['status']] ?? 'Semua'));
    BarisDetail('Tanggal', $filter['dari'] . $filter['sampai'] === '' ? 'Semua' : $tanggal($filter['dari']) . ' sampai ' . $tanggal($filter['sampai']));
    if ($filter['keyword'] !== '') {
        BarisDetail('Kata Kunci', Esc($filter['keyword']));
    }
    BarisDetail('Format', 'Excel (.xlsx)');
?>
<div class="alert alert-info mb-0">
    <small>File berisi dua sheet, yaitu transaksi dan rinciannya, untuk seluruh data yang sesuai dengan filter tabel.</small>
</div>
