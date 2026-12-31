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
            BatalkanRincian($Conn, 'Sesi stok opname tidak ditemukan.');
        }
        if ((int)$status['status'] === 1) {
            BatalkanRincian($Conn, 'Sesi stok opname sudah selesai dan tidak dapat diubah.');
        }
        $barang = JalankanQuery($Conn, "SELECT stok_barang, harga_beli FROM barang WHERE id_barang = ? FOR UPDATE", [$id_barang])->fetch_assoc();
        if (empty($barang)) {
            BatalkanRincian($Conn, 'Barang tidak ditemukan.');
        }
        $rincian = JalankanQuery($Conn, "SELECT * FROM stok_opename_barang WHERE id_stok_opename = ? AND id_barang = ?", [$id_stok_opename, $id_barang])->fetch_assoc();
        return [$barang, $rincian];
    }

    // Membatalkan transaksi lalu menampilkan alasannya
    function BatalkanRincian($Conn, $pesan) {
        $Conn->rollback();
        PesanGagal($pesan);
    }
?>
