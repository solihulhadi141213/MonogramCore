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
?>
