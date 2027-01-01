<?php
    // Menghitung notifikasi untuk lonceng pada navbar; hanya jumlahnya yang dikirim, bukan datanya.
    // Dipanggil setiap 5 detik sehingga memakai pemeriksaan sesi yang tidak memperpanjang masa berlaku login.
    include __DIR__ . "/../_Page/Dashboard/_ValidasiSesi.php";

    // Ambil seluruh izin pengguna dengan satu query
    $stmt = $Conn->prepare("SELECT kode FROM akses_ijin WHERE id_akses = ?");
    $stmt->bind_param("i", $id_akses);
    $stmt->execute();
    $ijin = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'kode');
    $stmt->close();
    if (!in_array('Notifikasi', $ijin, true)) {
        http_response_code(403);
        exit;
    }

    // Setiap notifikasi: izin halaman tujuan, query jumlah, alamat tujuan, ikon, warna, judul, dan keterangan (%s = jumlah)
    $daftar = [
        ['Daftar Master Barang', "SELECT COUNT(*) FROM barang t WHERE " . SyaratPerhatian('stok_menipis'), 'Barang&stok=menipis', 'bi-box-seam', 'warning', 'Barang Hampir Habis', '%s barang mencapai batas stok minimum'],
        ['Daftar Master Barang', "SELECT COUNT(*) FROM barang t WHERE " . SyaratPerhatian('tanpa_harga'), 'Barang&stok=tanpa_harga', 'bi-tag', 'warning', 'Barang Belum Ada Harga Jual', '%s barang belum memiliki harga jual'],
        ['Daftar Kode Batch', "SELECT COUNT(*) FROM barang_bacth t WHERE " . SyaratPerhatian('batch_kedaluwarsa'), 'BarangExpired&kondisi=kedaluwarsa', 'bi-calendar-x', 'danger', 'Barang Kedaluwarsa', '%s kode batch sudah kedaluwarsa'],
        ['Daftar Kode Batch', "SELECT COUNT(*) FROM barang_bacth t WHERE " . SyaratPerhatian('batch_segera'), 'BarangExpired&kondisi=segera', 'bi-calendar-event', 'warning', 'Barang Segera Kedaluwarsa', '%s kode batch mendekati tanggal kedaluwarsa']
    ];

    // Utang dan piutang dipisah per fitur agar jumlahnya sama dengan daftar yang dibuka
    $transaksi = [
        ['Penjualan', "'Penjualan', 'Retur Penjualan'", 'Daftar Penjualan', 'Penjualan'],
        ['Pembelian', "'Pembelian', 'Retur Pembelian'", 'Daftar Pembelian', 'Pembelian'],
        ['TransaksiOperasional', "'Biaya Operasional'", 'Daftar Transaksi Operasional', 'Transaksi Operasional']
    ];
    foreach ($transaksi as [$halaman, $kategori, $kode, $label]) {
        $sumber   = "SELECT COUNT(*) FROM (SELECT tr.status, tp.tanggal_tempo, tp.tanggal_peringatan FROM transaksi tr JOIN transaksi_tempo tp ON tp.id_transaksi = tr.id_transaksi WHERE tr.kategori_transaksi IN ({$kategori})) t WHERE ";
        $daftar[] = [$kode, $sumber . SyaratPerhatian('tempo_lewat'), $halaman . '&status=Lewat', 'bi-exclamation-circle', 'danger', $label . ' Lewat Tempo', '%s transaksi belum lunas dan melewati jatuh tempo'];
        $daftar[] = [$kode, $sumber . SyaratPerhatian('tempo_mendekati'), $halaman . '&status=Mendekati', 'bi-clock-history', 'warning', $label . ' Mendekati Tempo', '%s transaksi belum lunas mendekati jatuh tempo'];
    }

    // Sesi stok opname yang belum selesai dan data dasar yang belum tersedia
    $daftar[] = ['Daftar Stok Opname', "SELECT COUNT(*) FROM stok_opename WHERE status = 0", 'StockOpename&status=0', 'bi-clipboard-check', 'warning', 'Stok Opname Belum Selesai', '%s sesi masih dalam pengerjaan'];
    $daftar[] = ['Daftar Kas', "SELECT COUNT(*) = 0 FROM kas", 'Kas', 'bi-wallet2', 'danger', 'Kas Belum Tersedia', 'Tambahkan kas agar pembayaran dapat dicatat'];
    $daftar[] = ['Pengaturan Umum', "SELECT COUNT(*) = 0 FROM setting_general", 'SettingGeneral', 'bi-gear', 'danger', 'Pengaturan Umum Belum Diisi', 'Lengkapi identitas dan pengaturan aplikasi'];
    $daftar[] = ['Pengaturan Email Gateway', "SELECT COUNT(*) = 0 FROM setting_email_gateway WHERE status = 1", 'SettingEmail', 'bi-envelope', 'warning', 'Email Gateway Belum Aktif', 'Aplikasi belum dapat mengirim email'];
    $daftar[] = ['Pengaturan Kredensial Google', "SELECT COUNT(*) = 0 FROM setting_google WHERE status = 1", 'SettingGoogle', 'bi-google', 'warning', 'Kredensial Google Belum Aktif', 'Login dengan Google belum dapat digunakan'];

    // Hitung hanya notifikasi yang halamannya boleh dibuka pengguna
    $daftar = array_values(array_filter($daftar, fn($baris) => in_array($baris[0], $ijin, true)));
    $jumlah = [];
    try {
        if (!empty($daftar)) {
            $jumlah = $Conn->query("SELECT (" . implode("), (", array_column($daftar, 1)) . ")")->fetch_row();
        }
    } catch (mysqli_sql_exception $e) {
        error_log('Notifikasi: ' . $e->getMessage());
        http_response_code(500);
        exit;
    }

    // Susun daftar; jumlah jenis notifikasi dikirim melalui header untuk titik merah
    $isi   = '';
    $total = 0;
    foreach ($daftar as $i => [, , $alamat, $ikon, $warna, $judul, $keterangan]) {
        if ((int)$jumlah[$i] < 1) {
            continue;
        }
        $total++;
        $isi .= '<li><a class="dropdown-item notification-item" href="index.php?Page=' . htmlspecialchars($alamat, ENT_QUOTES, 'UTF-8') . '">'
            . '<i class="bi ' . $ikon . ' text-' . $warna . '" aria-hidden="true"></i>'
            . '<div><h4>' . $judul . '</h4><p>' . sprintf($keterangan, number_format((int)$jumlah[$i], 0, ',', '.')) . '</p></div></a></li>';
    }
    header('X-Jumlah-Notifikasi: ' . $total);
    header('Cache-Control: no-store');
    echo '<li class="dropdown-header">' . ($total > 0 ? 'Ada ' . $total . ' pemberitahuan' : 'Tidak ada pemberitahuan') . '</li>' . $isi;
?>