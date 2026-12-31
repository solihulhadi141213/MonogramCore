<?php
    // Validasi izin lalu tampilkan ringkasan data yang akan diekspor sesuai filter tabel
    $KodeIzin = 'Export Mutasi Kas';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiMutasiKas.php";
    $JumlahData = (int)$Conn->query("SELECT COUNT(*) AS jumlah FROM (SELECT t.id_transaksi " . QueryExportMutasi($Conn) . ") data")->fetch_assoc()['jumlah'];
    if ($JumlahData === 0) {
        PesanGagal('Tidak ada mutasi kas yang sesuai dengan filter.');
    }

    // Filter diteruskan ke proses export
    foreach (['id_kas', 'metode', 'dari', 'sampai', 'keyword', 'OrderBy', 'ShortBy'] as $nama) {
        $filter[$nama] = is_string($_POST[$nama] ?? null) ? trim($_POST[$nama]) : '';
        echo '<input type="hidden" name="' . $nama . '" value="' . Esc($filter[$nama]) . '">';
    }
    $tanggal = fn($nilai) => BacaTanggal($nilai) === null ? '...' : TampilTanggal($nilai);
    BarisDetail('Jumlah Data', number_format($JumlahData, 0, ',', '.') . ' data');
    BarisDetail('Kas', $filter['id_kas'] === '' ? 'Semua' : Esc(AmbilBaris($Conn, 'kas', 'id_kas', $filter['id_kas'])['nama_kas'] ?? '-'));
    BarisDetail('Metode', $filter['metode'] === '' ? 'Semua' : Esc($filter['metode']));
    BarisDetail('Tanggal', $filter['dari'] . $filter['sampai'] === '' ? 'Semua' : $tanggal($filter['dari']) . ' sampai ' . $tanggal($filter['sampai']));
    if ($filter['keyword'] !== '') {
        BarisDetail('Kode Mutasi', Esc($filter['keyword']));
    }
    BarisDetail('Format', 'Excel (.xlsx)');
?>
<div class="alert alert-info mb-0">
    <small>File berisi seluruh data yang sesuai dengan filter tabel, tidak hanya halaman yang sedang tampil.</small>
</div>
