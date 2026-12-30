<?php
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    date_default_timezone_set('Asia/Jakarta');

    // Catat waktu proses dan pastikan sesi, izin, serta token CSRF valid.
    $now = date('Y-m-d H:i:s');
    if (empty($SessionIdAkses)) {
        echo '<small class="text-danger">Sesi Akses Sudah Berakhir, Silakan Login Ulang</small>';
        exit;
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Tambah Member') !== 'Ada') {
        http_response_code(403);
        echo '<small class="text-danger">Maaf anda tidak memiliki ijin melakukan proses ini</small>';
        exit;
    }
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        echo '<small class="text-danger">Token keamanan tidak valid. Muat ulang halaman dan coba kembali.</small>';
        exit;
    }

    // Validasi input identitas dan tetapkan tanggal serta status awal member.
    if (empty($_POST['nama'])) {
        echo '<code class="text-danger">Nama member tidak boleh kosong</code>';
        exit;
    }
    $nama          = validateAndSanitizeInput($_POST['nama']);
    $tanggal_masuk = date('Y-m-d');
    $status        = 'Aktif';
    $kontak        = !empty($_POST['kontak']) ? validateAndSanitizeInput($_POST['kontak']) : "";
    $email         = !empty($_POST['email']) ? validateAndSanitizeInput($_POST['email']) : "";

    // Cek duplikasi email jika diisi
    if ($email !== '') {
        $stmtEmail = $Conn->prepare("SELECT id_anggota FROM anggota WHERE email = ? LIMIT 1");
        if ($stmtEmail !== false) {
            $stmtEmail->bind_param("s", $email);
            $stmtEmail->execute();
            if ($stmtEmail->get_result()->num_rows > 0) {
                $stmtEmail->close();
                echo '<code class="text-danger">Email member yang anda masukan sudah ada sebelumnya</code>';
                exit;
            }
            $stmtEmail->close();
        }
    }

    // Cek duplikasi dan format kontak jika diisi
    if ($kontak !== '') {
        if (strlen($kontak) > 20 || !preg_match("/^[0-9+\-\s]*$/", $kontak)) {
            echo '<small class="text-danger">Kontak maksimal 20 karakter numerik</small>';
            exit;
        }
        $stmtKontak = $Conn->prepare("SELECT id_anggota FROM anggota WHERE kontak = ? LIMIT 1");
        if ($stmtKontak !== false) {
            $stmtKontak->bind_param("s", $kontak);
            $stmtKontak->execute();
            if ($stmtKontak->get_result()->num_rows > 0) {
                $stmtKontak->close();
                echo '<code class="text-danger">Kontak member yang anda masukan sudah ada sebelumnya</code>';
                exit;
            }
            $stmtKontak->close();
        }
    }

    // Validasi upload foto jika ada
    $namabaru = "";
    if (!empty($_FILES['foto']['name'])) {
        $nama_gambar = $_FILES['foto']['name'];
        $ukuran_gambar = $_FILES['foto']['size'];
        $tmp_gambar = $_FILES['foto']['tmp_name'];
        $ext = strtolower(pathinfo($nama_gambar, PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'gif'];
        $mime = !empty($tmp_gambar) ? mime_content_type($tmp_gambar) : '';
        $allowedMime = ['image/jpeg', 'image/png', 'image/gif'];

        if (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true)) {
            echo '<small class="text-danger">Tipe file hanya boleh JPG, JPEG, PNG dan GIF</small>';
            exit;
        }
        if ($ukuran_gambar > 2000000) {
            echo '<small class="text-danger">File gambar tidak boleh lebih dari 2 MB</small>';
            exit;
        }

        $namabaru = bin2hex(random_bytes(12)) . '.' . $ext;
        $path = "../../assets/img/Anggota/" . $namabaru;
        if (!move_uploaded_file($tmp_gambar, $path)) {
            echo '<small class="text-danger">Upload file gambar gagal</small>';
            exit;
        }
    }

    // Siapkan nilai opsional lalu masukkan member memakai prepared statement.
    $emailParam  = ($email !== '') ? $email : null;
    $kontakParam = ($kontak !== '') ? $kontak : null;
    $fotoParam   = ($namabaru !== '') ? $namabaru : null;

    $stmtInsert = $Conn->prepare("INSERT INTO anggota (tanggal_masuk, nama, email, kontak, foto, status) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmtInsert === false) {
        echo '<small class="text-danger">Gagal menyiapkan query simpan data member</small>';
        exit;
    }

    $stmtInsert->bind_param("ssssss", $tanggal_masuk, $nama, $emailParam, $kontakParam, $fotoParam, $status);
    $InputAnggota = $stmtInsert->execute();
    $stmtInsert->close();

    // Catat aktivitas setelah insert berhasil dan kirim status proses ke form.
    if ($InputAnggota) {
        addLog($Conn, $SessionIdAkses, $now, "Member", "Tambah Member baru");
        echo '<small class="text-success" id="NotifikasiTambahAnggotaBerhasil">Success</small>';
    } else {
        echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan data member</small>';
    }
?>
