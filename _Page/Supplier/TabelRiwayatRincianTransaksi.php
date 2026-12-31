<?php
    // Tampilkan riwayat rincian barang dari pembelian dan retur satu supplier
    $KolomTabel = 10;
    include "_ValidasiRiwayat.php";
    include "../Pembelian/_FungsiPembelian.php";

    // Kolom yang boleh dipakai untuk mengurutkan dan mencari
    $petaKolom = ['tanggal' => 't.datetime_transaksi', 'nama_barang' => 'r.nama_barang', 'kategori' => 't.kategori_transaksi', 'status' => 't.status'];
    $page      = (int)$_POST['page'];
    $batas     = (int)$_POST['batas'];
    $urut      = $petaKolom[$_POST['OrderBy'] ?? ''] ?? 't.datetime_transaksi';
    $arah      = $_POST['ShortBy'];
    [$syarat, $tipe, $parameter] = SyaratRiwayat($petaKolom, ['t.kode_transaksi', 'r.kode_barang', 'r.nama_barang']);

    // Kode dapat diklik untuk melihat detail transaksi jika pengguna berizin
    $IjinDetail = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Pembelian') === 'Ada';

    // Hitung jumlah halaman lalu ambil data pada halaman yang diminta
    try {
        $sumber = "FROM transaksi t JOIN transaksi_rincian r ON r.id_transaksi = t.id_transaksi WHERE {$syarat}";
        $stmt   = $Conn->prepare("SELECT COUNT(*) AS jumlah {$sumber}");
        $stmt->bind_param($tipe, ...$parameter);
        $stmt->execute();
        $jumlahHalaman = max(1, (int)ceil((int)$stmt->get_result()->fetch_assoc()['jumlah'] / $batas));
        $stmt->close();
        $page   = min($page, $jumlahHalaman);
        $posisi = ($page - 1) * $batas;
        $stmt   = $Conn->prepare("SELECT t.id_transaksi, t.kode_transaksi, t.kategori_transaksi, t.datetime_transaksi, r.* {$sumber} ORDER BY {$urut} {$arah}, r.id_transaksi_rincian {$arah} LIMIT {$posisi}, {$batas}");
        $stmt->bind_param($tipe, ...$parameter);
        $stmt->execute();
        $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } catch (Throwable $e) {
        error_log('Riwayat rincian supplier: ' . $e->getMessage());
        echo '<tr><td colspan="10" class="text-center"><small class="text-danger">Riwayat rincian barang gagal dimuat.</small></td></tr>';
        exit;
    }

    // Tampilkan baris; informasi halaman dibaca oleh Supplier.js dari baris pertama
    $halaman = ' data-halaman="' . $page . '" data-jumlah-halaman="' . $jumlahHalaman . '"';
    if (empty($daftar)) {
        echo '<tr' . $halaman . '><td colspan="10" class="text-center"><small class="text-danger">Tidak ada rincian barang yang ditemukan</small></td></tr>';
        exit;
    }
    $rupiah = fn($nilai) => number_format((float)$nilai, 0, ',', '.');
    foreach ($daftar as $urutan => $data) {
        $kode = Esc($data['kode_transaksi']);
        $kode = $IjinDetail ? '<a href="javascript:void(0);" class="text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalDetailTransaksi" data-id="' . (int)$data['id_transaksi'] . '">' . $kode . '</a>' : $kode;
        echo '<tr' . ($urutan === 0 ? $halaman : '') . '>
            <td><small>' . ($posisi + $urutan + 1) . '</small></td>
            <td class="text-nowrap"><small>' . Esc(UtcKeLokal($data['datetime_transaksi'], 'd/m/Y')) . '<br>' . $kode . '</small></td>
            <td><small>' . Esc($data['nama_barang']) . ' ' . ($data['kategori_transaksi'] === 'Pembelian' ? '' : LabelKategoriPembelian($data['kategori_transaksi'])) . '</small></td>
            <td><small>' . $rupiah($data['harga']) . '</small></td>
            <td><small>' . FormatAngka($data['qty']) . '</small></td>
            <td><small>' . Esc($data['satuan']) . '</small></td>
            <td><small>' . $rupiah($data['sub_total']) . '</small></td>
            <td><small>' . $rupiah($data['diskon_rp']) . '</small></td>
            <td><small>' . $rupiah($data['ppn_rp']) . '</small></td>
            <td><small>' . $rupiah($data['total'] + $data['ppn_rp']) . '</small></td>
        </tr>';
    }
?>