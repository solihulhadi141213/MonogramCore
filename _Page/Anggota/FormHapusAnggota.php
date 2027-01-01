<?php
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";
    include "../../_Config/Session.php";
    include "../Riwayat/_PeringatanHapus.php";

    // Pastikan sesi dan izin hapus tersedia sebelum menyiapkan konfirmasi.
    if (empty($SessionIdAkses)) {
        echo '<div class="row"><div class="col-md-12 mb-3 text-center"><small class="text-danger">Sesi Akses Sudah Berakhir, Silakan Login Ulang</small></div></div>';
        exit;
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Member') !== 'Ada') {
        http_response_code(403);
        echo '<div class="row"><div class="col-md-12 mb-3 text-center"><small class="text-danger">Maaf anda tidak memiliki ijin melakukan proses ini</small></div></div>';
        exit;
    }
    // Validasi ID dan ambil ringkasan member yang akan dihapus.
    if (empty($_POST['id_anggota'])) {
        echo '<div class="row"><div class="col-md-12 mb-3 text-center"><small class="text-danger">ID Member Tidak Boleh Kosong!</small></div></div>';
        exit;
    }

    $id_anggota = (int)validateAndSanitizeInput($_POST['id_anggota']);
    $stmt = $Conn->prepare("SELECT id_anggota, tanggal_masuk, nama, email, kontak, status FROM anggota WHERE id_anggota = ? LIMIT 1");
    $Data = null;
    if ($stmt !== false) {
        $stmt->bind_param("i", $id_anggota);
        $stmt->execute();
        $Data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }

    if (empty($Data)) {
        echo '<div class="row"><div class="col-md-12 mb-3 text-center"><small class="text-danger">Data member tidak ditemukan.</small></div></div>';
        exit;
    }

    // Escape data ringkasan dan sisipkan token CSRF untuk proses hapus.
    $nama         = htmlspecialchars($Data['nama'] ?? '-', ENT_QUOTES, 'UTF-8');
    $email        = htmlspecialchars(!empty($Data['email']) ? $Data['email'] : '-', ENT_QUOTES, 'UTF-8');
    $kontak       = htmlspecialchars(!empty($Data['kontak']) ? $Data['kontak'] : '-', ENT_QUOTES, 'UTF-8');
    $status       = htmlspecialchars($Data['status'] ?? '-', ENT_QUOTES, 'UTF-8');
    $TanggalMasuk = !empty($Data['tanggal_masuk']) ? date('d/m/Y', strtotime($Data['tanggal_masuk'])) : '-';
    $csrfToken    = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
?>
    <input type="hidden" name="id_anggota" value="<?php echo $id_anggota; ?>">
    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
    <div class="row mb-2">
        <div class="col col-4">Nama Lengkap</div>
        <div class="col col-8"><span class="text text-muted"><?php echo $nama; ?></span></div>
    </div>
    <div class="row mb-2">
        <div class="col col-4">Kontak</div>
        <div class="col col-8"><span class="text text-muted"><?php echo $kontak; ?></span></div>
    </div>
    <div class="row mb-2">
        <div class="col col-4">Email</div>
        <div class="col col-8"><span class="text text-muted"><?php echo $email; ?></span></div>
    </div>
    <div class="row mb-2">
        <div class="col col-4">Status</div>
        <div class="col col-8"><span class="text text-muted"><?php echo $status; ?></span></div>
    </div>
    <div class="row mb-3">
        <div class="col col-4">Tanggal Masuk</div>
        <div class="col col-8"><span class="text text-muted"><?php echo $TanggalMasuk; ?></span></div>
    </div>
    <div class="row">
        <div class="col col-md-12">
            <div class="alert alert-danger text-center">
                <b>Penting!</b><br>
                <?php echo PeringatanRiwayat($Conn, 'transaksi', 'id_anggota', (int)$id_anggota, 'member'); ?>
                Data yang sudah dihapus tidak dapat dikembalikan lagi.<br>
                Apakah anda yakin akan menghapus data tersebut?
            </div>
        </div>
    </div>
