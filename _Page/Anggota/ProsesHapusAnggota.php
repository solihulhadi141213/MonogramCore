<?php
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    date_default_timezone_set('Asia/Jakarta');

    // Catat waktu dan validasi sesi, izin hapus, serta token CSRF.
    $now = date('Y-m-d H:i:s');
    if (empty($SessionIdAkses)) {
        echo '<small class="text-danger">Sesi Akses Sudah Berakhir, Silakan Login Ulang</small>';
        exit;
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Member') !== 'Ada') {
        http_response_code(403);
        echo '<small class="text-danger">Maaf anda tidak memiliki ijin melakukan proses ini</small>';
        exit;
    }
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        echo '<small class="text-danger">Token keamanan tidak valid. Muat ulang halaman dan coba kembali.</small>';
        exit;
    }
    if (empty($_POST['id_anggota'])) {
        echo '<code class="text-danger">ID Member Tidak Boleh Kosong</code>';
        exit;
    }

    // Validasi ID member sebelum menyiapkan penghapusan.
    $id_anggota = (int)validateAndSanitizeInput($_POST['id_anggota']);

    // Ambil foto lama agar berkasnya dapat dibersihkan setelah data terhapus.
    $stmtCek = $Conn->prepare("SELECT id_anggota, foto FROM anggota WHERE id_anggota = ? LIMIT 1");
    $Data = null;
    if ($stmtCek !== false) {
        $stmtCek->bind_param("i", $id_anggota);
        $stmtCek->execute();
        $Data = $stmtCek->get_result()->fetch_assoc();
        $stmtCek->close();
    }

    if (empty($Data)) {
        echo '<code class="text-danger">ID Member Tidak Valid Atau Tidak Ditemukan Pada Database</code>';
        exit;
    }

    $FotoLama = $Data['foto'] ?? '';
    // Hapus data dengan prepared statement, lalu bersihkan foto dan catat log.
    $stmtDel = $Conn->prepare("DELETE FROM anggota WHERE id_anggota = ?");
    if ($stmtDel === false) {
        echo '<code class="text-danger">Gagal menyiapkan query hapus member</code>';
        exit;
    }

    $stmtDel->bind_param("i", $id_anggota);
    $HapusAnggota = $stmtDel->execute();
    $stmtDel->close();

    if ($HapusAnggota) {
        if (!empty($FotoLama) && $FotoLama !== 'No-Image.png') {
            $LokasiFotoLama = "../../assets/img/Anggota/" . basename($FotoLama);
            if (file_exists($LokasiFotoLama)) {
                @unlink($LokasiFotoLama);
            }
        }
        addLog($Conn, $SessionIdAkses, $now, "Member", "Hapus Member");
        echo '<small class="text-success" id="NotifikasiHapusAnggotaBerhasil">Success</small>';
    } else {
        echo '<code class="text-danger">Terjadi Kesalahan Pada Saat Menghapus Data Member</code>';
    }
?>
