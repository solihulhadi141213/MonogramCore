<?php
    // Berkas pendukung: konstanta dan fungsi fitur Stok Opname.
    // Dimuat setelah ../Barang/_FungsiBarang.php.
    if (!function_exists('BacaTanggal')) {
        http_response_code(404);
        exit;
    }

    // Pilihan status sesuai kolom stok_opename.status
    const STATUS_SESI = [0 => 'Dalam Pengerjaan', 1 => 'Selesai'];

    // Sesi beserta jumlah item, total selisih positif (kelebihan), dan total selisih negatif (kekurangan)
    const SUMBER_SESI = '(SELECT s.id_stok_opename, s.tanggal, s.status, COUNT(r.id_stok_opename_barang) AS jumlah_item,
        COALESCE(SUM(IF(r.jumlah > 0, r.jumlah, 0)), 0) AS kelebihan, COALESCE(SUM(IF(r.jumlah < 0, r.jumlah, 0)), 0) AS kekurangan
        FROM stok_opename s LEFT JOIN stok_opename_barang r ON r.id_stok_opename = s.id_stok_opename GROUP BY s.id_stok_opename)';

    // Menampilkan status sesi dalam bentuk penanda warna
    function LabelStatusSesi($status) {
        return '<span class="badge ' . ((int)$status === 1 ? 'bg-success' : 'bg-warning text-dark') . '">' . STATUS_SESI[(int)$status] . '</span>';
    }

    // Menampilkan nominal selisih; nilai negatif diberi warna merah karena berarti kerugian
    function LabelSelisihRupiah($nilai) {
        return (float)$nilai < 0 ? '<span class="text-danger">' . TampilRupiah($nilai) . '</span>' : TampilRupiah($nilai);
    }

    // Mengambil sesi beserta ringkasannya dari id yang dikirim; menghentikan proses jika tidak ditemukan
    function AmbilSesiWajib($Conn) {
        $id   = (int)AmbilDataWajib($Conn, 'stok_opename', 'id_stok_opename', 'Sesi stok opname')['id_stok_opename'];
        $stmt = $Conn->prepare("SELECT t.* FROM " . SUMBER_SESI . " t WHERE t.id_stok_opename = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $sesi = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (empty($sesi)) {
            PesanGagal('Sesi stok opname tidak ditemukan.');
        }
        return $sesi;
    }

    // Menghentikan proses jika sesi sudah selesai karena datanya terkunci
    function WajibSesiBerjalan($sesi) {
        if ((int)$sesi['status'] === 1) {
            PesanGagal('Sesi stok opname sudah selesai dan tidak dapat diubah.');
        }
    }

    // Menjalankan query dengan parameter; mengembalikan hasil untuk SELECT
    function JalankanQuery($Conn, $sql, $params) {
        $stmt = $Conn->prepare($sql);
        $stmt->execute($params);
        $hasil = $stmt->get_result();
        $stmt->close();
        return $hasil;
    }

    // Semua barang beserta hasil hitungnya pada satu sesi; barang yang belum dihitung memakai stok dan harga saat ini
    function SumberRincian($id_stok_opename) {
        return '(SELECT b.id_barang, b.kode_barang, b.nama_barang, b.satuan_barang, b.stok_barang, b.harga_beli AS harga_barang, r.id_stok_opename_barang,
            COALESCE(r.harga_beli, b.harga_beli, 0) AS harga, COALESCE(r.stok_awal, b.stok_barang, 0) AS stok_awal,
            r.stok_akhir, r.stok_gap, r.jumlah, r.keterangan
            FROM barang b LEFT JOIN stok_opename_barang r ON r.id_barang = b.id_barang AND r.id_stok_opename = ' . (int)$id_stok_opename . ')';
    }

    // Mengambil id sesi dan id barang dari parameter id_rincian berformat "idSesi-idBarang"
    function AmbilIdRincian() {
        if (!is_string($_POST['id_rincian'] ?? null) || !preg_match('/^(\d{1,10})-(\d{1,10})$/D', $_POST['id_rincian'], $cocok)) {
            PesanGagal('Rincian stok opname tidak valid.');
        }
        return [(int)$cocok[1], (int)$cocok[2]];
    }

    // Mengambil sesi dan rincian barang yang dipilih; menghentikan proses jika salah satunya tidak ditemukan
    function AmbilRincianWajib($Conn) {
        [$id_stok_opename, $id_barang] = AmbilIdRincian();
        $_POST['id_stok_opename'] = (string)$id_stok_opename;
        $sesi = AmbilSesiWajib($Conn);
        $stmt = $Conn->prepare("SELECT t.* FROM " . SumberRincian($sesi['id_stok_opename']) . " t WHERE t.id_barang = ?");
        $stmt->bind_param("i", $id_barang);
        $stmt->execute();
        $rincian = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (empty($rincian)) {
            PesanGagal('Barang tidak ditemukan.');
        }
        return [$sesi, $rincian];
    }

    // Mengunci sesi dan barang di dalam transaksi agar tidak diubah pengguna lain selama rincian diproses
    // Hasil: [stok dan harga barang saat ini, rincian yang sudah tercatat atau null]
    function KunciRincian($Conn, $id_stok_opename, $id_barang) {
        $status = JalankanQuery($Conn, "SELECT status FROM stok_opename WHERE id_stok_opename = ? FOR SHARE", [$id_stok_opename])->fetch_assoc();
        if (empty($status)) {
            BatalkanTransaksi($Conn, 'Sesi stok opname tidak ditemukan.');
        }
        if ((int)$status['status'] === 1) {
            BatalkanTransaksi($Conn, 'Sesi stok opname sudah selesai dan tidak dapat diubah.');
        }
        $barang = JalankanQuery($Conn, "SELECT stok_barang, harga_beli FROM barang WHERE id_barang = ? FOR UPDATE", [$id_barang])->fetch_assoc();
        if (empty($barang)) {
            BatalkanTransaksi($Conn, 'Barang tidak ditemukan.');
        }
        $rincian = JalankanQuery($Conn, "SELECT * FROM stok_opename_barang WHERE id_stok_opename = ? AND id_barang = ?", [$id_stok_opename, $id_barang])->fetch_assoc();
        return [$barang, $rincian];
    }

    // Membatalkan transaksi lalu menampilkan alasannya
    function BatalkanTransaksi($Conn, $pesan) {
        $Conn->rollback();
        PesanGagal($pesan);
    }

    // Menghitung jumlah barang yang belum dihitung pada satu sesi
    function JumlahBelumDihitung($Conn, $id_stok_opename) {
        $sql = "SELECT COUNT(*) AS jumlah FROM barang b WHERE NOT EXISTS (SELECT 1 FROM stok_opename_barang r WHERE r.id_barang = b.id_barang AND r.id_stok_opename = ?)";
        return (int)JalankanQuery($Conn, $sql, [$id_stok_opename])->fetch_assoc()['jumlah'];
    }

    // Menyimpan tanggal dan status sesi; dipakai form edit dan tombol Selesaikan Sesi
    // Sesi berstatus Selesai terkunci, sehingga perlu izin khusus dan minimal satu barang yang sudah dihitung
    function SimpanSesi($Conn, $SessionIdAkses, $id_stok_opename, $tanggal, $status) {
        if ($status === 1 && IjinAksesSaya($Conn, $SessionIdAkses, 'Selesaikan Stok Opname') !== 'Ada') {
            http_response_code(403);
            PesanGagal('Maaf, anda tidak memiliki izin menyelesaikan sesi stok opname.');
        }
        try {
            // Baris sesi dikunci agar penghitungan yang sedang disimpan selesai lebih dulu
            $Conn->begin_transaction();
            $sesi = JalankanQuery($Conn, "SELECT status FROM stok_opename WHERE id_stok_opename = ? FOR UPDATE", [$id_stok_opename])->fetch_assoc();
            if (empty($sesi) || (int)$sesi['status'] === 1) {
                BatalkanTransaksi($Conn, 'Sesi stok opname sudah selesai atau dihapus oleh pengguna lain.');
            }
            if ($status === 1 && empty(JalankanQuery($Conn, "SELECT 1 FROM stok_opename_barang WHERE id_stok_opename = ? LIMIT 1", [$id_stok_opename])->fetch_row())) {
                BatalkanTransaksi($Conn, 'Belum ada barang yang dihitung pada sesi ini, sehingga sesi belum dapat diselesaikan.');
            }
            JalankanQuery($Conn, "UPDATE stok_opename SET tanggal = ?, status = ? WHERE id_stok_opename = ?", [$tanggal, $status, $id_stok_opename]);
            $Conn->commit();
        } catch (Throwable $e) {
            $Conn->rollback();
            PesanErrorServer('Simpan sesi stok opname', $e);
        }
        addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Stok Opname', $status === 1 ? 'Selesaikan Sesi Stok Opname' : 'Edit Sesi Stok Opname');
    }
?>
