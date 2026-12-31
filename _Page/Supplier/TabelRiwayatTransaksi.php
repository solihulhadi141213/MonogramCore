<?php
    // Tampilkan riwayat transaksi satu supplier dari tabel transaksi
    $KolomTabel = 8;
    include "_ValidasiRiwayat.php";

    // Kolom yang boleh dipakai untuk mengurutkan dan mencari
    $petaKolom   = ['tanggal' => 'datetime_transaksi', 'kategori' => 'kategori_transaksi', 'status' => 'status'];
    $id_supplier = (int)$_POST['id_supplier'];
    $page        = (int)$_POST['page'];
    $batas       = (int)$_POST['batas'];
    $urut        = $petaKolom[$_POST['OrderBy'] ?? ''] ?? 'datetime_transaksi';
    $arah        = $_POST['ShortBy'];
    $keyword_by  = $petaKolom[$_POST['keyword_by'] ?? ''] ?? '';
    $keyword     = trim($_POST['keyword'] ?? '');

    // Susun syarat pencarian; tanggal lokal pengguna diubah menjadi rentang UTC
    $syarat    = "id_supplier = ?";
    $tipe      = "i";
    $parameter = [$id_supplier];
    if ($keyword !== '') {
        if ($keyword_by === 'datetime_transaksi') {
            $awal    = LokalKeUtc($keyword);
            $akhir   = $awal === '' ? '' : LokalKeUtc(date('Y-m-d', strtotime($keyword . ' +1 day')));
            $syarat .= " AND datetime_transaksi >= ? AND datetime_transaksi < ?";
            $tipe   .= "ss";
            array_push($parameter, $awal ?: '9999-12-31 00:00:00', $akhir ?: '9999-12-31 00:00:00');
        } else {
            $kolomCari = $keyword_by === '' ? ['kode_transaksi', 'kategori_transaksi', 'status'] : [$keyword_by];
            $syarat   .= " AND (" . implode(' OR ', array_map(fn($kolom) => "$kolom LIKE ?", $kolomCari)) . ")";
            foreach ($kolomCari as $kolom) {
                $tipe       .= "s";
                $parameter[] = '%' . addcslashes($keyword, '%_\\') . '%';
            }
        }
    }

    // Hitung jumlah halaman lalu ambil data pada halaman yang diminta
    try {
        $stmt = $Conn->prepare("SELECT COUNT(*) AS jumlah FROM transaksi WHERE $syarat");
        $stmt->bind_param($tipe, ...$parameter);
        $stmt->execute();
        $jumlahData = (int)$stmt->get_result()->fetch_assoc()['jumlah'];
        $stmt->close();
        $jumlahHalaman = max(1, (int)ceil($jumlahData / $batas));
        $page   = min($page, $jumlahHalaman);
        $posisi = ($page - 1) * $batas;
        $stmt = $Conn->prepare("SELECT kode_transaksi, kategori_transaksi, datetime_transaksi, jumlah, pembayaran, selisih, status FROM transaksi WHERE $syarat ORDER BY $urut $arah, id_transaksi $arah LIMIT $posisi, $batas");
        $stmt->bind_param($tipe, ...$parameter);
        $stmt->execute();
        $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } catch (Throwable $e) {
        error_log('Riwayat transaksi supplier: ' . $e->getMessage());
        echo '<tr><td colspan="8" class="text-center"><small class="text-danger">Riwayat transaksi gagal dimuat.</small></td></tr>';
        exit;
    }

    // Tampilkan baris; informasi halaman dibaca oleh Supplier.js dari baris pertama
    $halaman = ' data-halaman="' . $page . '" data-jumlah-halaman="' . $jumlahHalaman . '"';
    if (empty($daftar)) {
        echo '<tr' . $halaman . '><td colspan="8" class="text-center"><small class="text-danger">Tidak ada data transaksi yang ditemukan</small></td></tr>';
        exit;
    }
    foreach ($daftar as $urutan => $data) {
        $rupiah        = fn($nilai) => number_format((float)$nilai, 0, ',', '.');
        $labelKategori = $data['kategori_transaksi'] === 'Pembelian' ? 'badge-primary' : 'badge-secondary';
        $labelStatus   = $data['status'] === 'Lunas' ? 'badge-success' : 'badge-warning';
        echo '<tr' . ($urutan === 0 ? $halaman : '') . '>
            <td><small>' . ($posisi + $urutan + 1) . '</small></td>
            <td><small>' . UtcKeLokal($data['datetime_transaksi'], 'd/m/Y') . '</small></td>
            <td><small>' . Esc($data['kode_transaksi']) . '</small></td>
            <td><small><span class="badge ' . $labelKategori . '">' . Esc($data['kategori_transaksi']) . '</span></small></td>
            <td><small>' . $rupiah($data['jumlah']) . '</small></td>
            <td><small>' . $rupiah($data['pembayaran']) . '</small></td>
            <td><small>' . $rupiah($data['selisih']) . '</small></td>
            <td><small><span class="badge ' . $labelStatus . '">' . Esc($data['status']) . '</span></small></td>
        </tr>';
    }
?>