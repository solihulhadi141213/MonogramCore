<?php
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    date_default_timezone_set('Asia/Jakarta');

    $now = date('Y-m-d H:i:s');
    if (empty($SessionIdAkses)) {
        echo '<small class="text-danger">Sesi Akses Sudah Berakhir, Silakan Login Ulang</small>';
        exit;
    }
    if (empty($_POST['id_anggota'])) {
        echo '<code class="text-danger">ID Member Tidak Boleh Kosong</code>';
        exit;
    }

    $id_anggota = (int)validateAndSanitizeInput($_POST['id_anggota']);

    // Cek keberadaan data dan foto lama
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
