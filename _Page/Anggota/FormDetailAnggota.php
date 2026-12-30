<?php
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";
    include "../../_Config/Session.php";

    // Pastikan sesi dan izin detail tersedia sebelum membaca identitas member.
    if (empty($SessionIdAkses)) {
        echo '<div class="row"><div class="col-md-12 mb-3 text-center"><small class="text-danger">Sesi Akses Sudah Berakhir, Silakan Login Ulang</small></div></div>';
        exit;
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Member') !== 'Ada') {
        http_response_code(403);
        echo '<div class="row"><div class="col-md-12 mb-3 text-center"><small class="text-danger">Maaf anda tidak memiliki ijin melakukan proses ini</small></div></div>';
        exit;
    }
    // Validasi ID lalu ambil satu baris data member dengan prepared statement.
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

    // Escape nilai database dan siapkan label agar aman ditampilkan pada modal.
    $nama         = htmlspecialchars($Data['nama'] ?? '-', ENT_QUOTES, 'UTF-8');
    $email        = htmlspecialchars(!empty($Data['email']) ? $Data['email'] : '-', ENT_QUOTES, 'UTF-8');
    $kontak       = htmlspecialchars(!empty($Data['kontak']) ? $Data['kontak'] : '-', ENT_QUOTES, 'UTF-8');
    $foto         = !empty($Data['foto']) ? rawurlencode(basename($Data['foto'])) : 'No-Image.png';
    $status       = $Data['status'] ?? 'Aktif';
    $TanggalMasuk = !empty($Data['tanggal_masuk']) ? date('d/m/Y', strtotime($Data['tanggal_masuk'])) : '-';
    $LabelStatus  = ($status === "Keluar") ? '<span class="badge bg-danger">Keluar</span>' : '<span class="badge bg-success">Aktif</span>';
?>
    <div class="row mb-3">
        <div class="col-md-12 text-center mb-4">
            <img src="assets/img/Anggota/<?php echo $foto; ?>" alt="Foto Member" style="width: 140px; height: 140px; object-fit: cover;" class="rounded-circle border">
        </div>
        <hr>
        <div class="col-md-12 mb-3">
            <div class="row mb-3">
                <div class="col-4">Nama Lengkap</div>
                <div class="col-8"><span class="text text-muted"><?php echo $nama; ?></span></div>
            </div>
            <div class="row mb-3">
                <div class="col-4">Tgl.Masuk</div>
                <div class="col-8"><span class="text text-muted"><?php echo $TanggalMasuk; ?></span></div>
            </div>
            <div class="row mb-3">
                <div class="col-4">Email</div>
                <div class="col-8"><span class="text text-muted"><?php echo $email; ?></span></div>
            </div>
            <div class="row mb-3">
                <div class="col-4">Kontak</div>
                <div class="col-8"><span class="text text-muted"><?php echo $kontak; ?></span></div>
            </div>
            <div class="row mb-3">
                <div class="col-4">Status</div>
                <div class="col-8"><?php echo $LabelStatus; ?></div>
            </div>
        </div>
    </div>
