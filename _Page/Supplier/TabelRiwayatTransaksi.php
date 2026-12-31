<?php
    // Tampilkan riwayat transaksi satu supplier dari tabel transaksi
    $KolomTabel = 8;
    include "_ValidasiRiwayat.php";

    // Kolom yang boleh dipakai untuk mengurutkan dan mencari
    $petaKolom = ['tanggal' => 't.datetime_transaksi', 'kategori' => 't.kategori_transaksi', 'status' => 't.status'];
    $page      = (int)$_POST['page'];
    $batas     = (int)$_POST['batas'];
    $urut      = $petaKolom[$_POST['OrderBy'] ?? ''] ?? 't.datetime_transaksi';
    $arah      = $_POST['ShortBy'];
    [$syarat, $tipe, $parameter] = SyaratRiwayat($petaKolom, ['t.kode_transaksi', 't.kategori_transaksi', 't.status']);

    // Kode dapat diklik untuk melihat detail transaksi jika pengguna berizin
    $IjinDetail = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Pembelian') === 'Ada';

    // Hitung jumlah halaman lalu ambil data pada halaman yang diminta
    try {
        $stmt = $Conn->prepare("SELECT COUNT(*) AS jumlah FROM transaksi t WHERE $syarat");
        $stmt->bind_param($tipe, ...$parameter);
        $stmt->execute();
        $jumlahData = (int)$stmt->get_result()->fetch_assoc()['jumlah'];
        $stmt->close();
        $jumlahHalaman = max(1, (int)ceil($jumlahData / $batas));
        $page   = min($page, $jumlahHalaman);
        $posisi = ($page - 1) * $batas;
        $stmt = $Conn->prepare("SELECT t.id_transaksi, t.kode_transaksi, t.kategori_transaksi, t.datetime_transaksi, t.jumlah, t.pembayaran, t.selisih, t.status FROM transaksi t WHERE $syarat ORDER BY $urut $arah, t.id_transaksi $arah LIMIT $posisi, $batas");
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
            <td><small>' . ($IjinDetail ? '<a href="javascript:void(0);" class="text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalDetailTransaksi" data-id="' . (int)$data['id_transaksi'] . '">' . Esc($data['kode_transaksi']) . '</a>' : Esc($data['kode_transaksi'])) . '</small></td>
            <td><small><span class="badge ' . $labelKategori . '">' . Esc($data['kategori_transaksi']) . '</span></small></td>
            <td><small>' . $rupiah($data['jumlah']) . '</small></td>
            <td><small>' . $rupiah($data['pembayaran']) . '</small></td>
            <td><small>' . $rupiah($data['selisih']) . '</small></td>
            <td><small><span class="badge ' . $labelStatus . '">' . Esc($data['status']) . '</span></small></td>
        </tr>';
    }
?>