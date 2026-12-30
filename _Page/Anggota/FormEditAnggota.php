<?php
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";
    include "../../_Config/Session.php";

    // Pastikan sesi dan izin edit tersedia sebelum membaca data form.
    if (empty($SessionIdAkses)) {
        echo '<div class="row"><div class="col-md-12 mb-3 text-center"><small class="text-danger">Sesi Akses Sudah Berakhir, Silakan Login Ulang</small></div></div>';
        exit;
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Member') !== 'Ada') {
        http_response_code(403);
        echo '<div class="row"><div class="col-md-12 mb-3 text-center"><small class="text-danger">Maaf anda tidak memiliki ijin melakukan proses ini</small></div></div>';
        exit;
    }
    // Validasi ID dan ambil nilai member yang akan dimuat ke form edit.
    if (empty($_POST['id_anggota'])) {
        echo '<div class="row"><div class="col-md-12 mb-3 text-center"><small class="text-danger">ID Member Tidak Boleh Kosong!</small></div></div>';
        exit;
    }

    $id_anggota = (int)validateAndSanitizeInput($_POST['id_anggota']);
    $stmt = $Conn->prepare("SELECT id_anggota, tanggal_masuk, nama, email, kontak, foto, status FROM anggota WHERE id_anggota = ? LIMIT 1");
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

    // Escape nilai database dan sertakan token CSRF pada form edit.
    $tanggal_masuk = htmlspecialchars($Data['tanggal_masuk'] ?? '', ENT_QUOTES, 'UTF-8');
    $nama          = htmlspecialchars($Data['nama'] ?? '', ENT_QUOTES, 'UTF-8');
    $email         = htmlspecialchars($Data['email'] ?? '', ENT_QUOTES, 'UTF-8');
    $kontak        = htmlspecialchars($Data['kontak'] ?? '', ENT_QUOTES, 'UTF-8');
    $status        = $Data['status'] ?? 'Aktif';
    $csrfToken     = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
?>
    <input type="hidden" name="id_anggota" value="<?php echo $id_anggota; ?>">
    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
    <div class="row mb-3">
        <div class="col-md-12">
            <label for="nama_edit">Nama Lengkap</label>
            <input type="text" name="nama" id="nama_edit" class="form-control" value="<?php echo $nama; ?>" required>
        </div>
    </div>
    <div class="row mb-3">
        <div class="col-md-12">
            <label for="tanggal_masuk_edit">Tanggal Masuk</label>
            <input type="date" name="tanggal_masuk" id="tanggal_masuk_edit" class="form-control" value="<?php echo $tanggal_masuk; ?>" required>
        </div>
    </div>
    <div class="row mb-3">
        <div class="col-md-12">
            <label for="kontak_edit">No. Kontak</label>
            <input type="text" name="kontak" id="kontak_edit" class="form-control" placeholder="0812xxxxxxxx" value="<?php echo $kontak; ?>">
        </div>
    </div>
    <div class="row mb-3">
        <div class="col-md-12">
            <label for="email_edit">Email</label>
            <input type="email" name="email" id="email_edit" class="form-control" placeholder="email@domain.com" value="<?php echo $email; ?>">
        </div>
    </div>
    <div class="row mb-3">
        <div class="col-md-12">
            <label for="status_edit">Status Member</label>
            <select name="status" id="status_edit" class="form-control" required>
                <option value="Aktif" <?php echo ($status === "Aktif") ? "selected" : ""; ?>>Aktif</option>
                <option value="Keluar" <?php echo ($status === "Keluar") ? "selected" : ""; ?>>Keluar</option>
            </select>
        </div>
    </div>
    <div class="row mb-3">
        <div class="col-md-12">
            <label for="foto_edit">Foto Member</label>
            <label class="upload-dropzone" id="DropzoneFotoEditAnggota" for="foto_edit">
                <input type="file" name="foto" id="foto_edit" class="upload-dropzone__input" accept="image/jpeg,image/png,image/gif">
                <i class="bi bi-cloud-arrow-up upload-dropzone__icon" aria-hidden="true"></i>
                <span class="upload-dropzone__title">Seret foto ke sini atau klik untuk memilih</span>
                <small class="upload-dropzone__description">Foto baru akan menggantikan foto saat ini. Maksimal 2 MB (JPG, JPEG, PNG, dan GIF)</small>
                <small class="upload-dropzone__filename" id="NamaFileFotoEditAnggota">
                    <?php echo !empty($Data['foto']) ? 'Foto saat ini tersimpan' : 'Belum ada foto dipilih'; ?>
                </small>
            </label>
        </div>
    </div>
