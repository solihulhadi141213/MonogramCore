<?php
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    date_default_timezone_set('Asia/Jakarta');

    // Pastikan sesi, izin edit, dan token CSRF valid sebelum mengolah data.
    $now = date('Y-m-d H:i:s');
    if (empty($SessionIdAkses)) {
        echo '<small class="text-danger">Sesi Akses Sudah Berakhir, Silakan Login Ulang</small>';
        exit;
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Member') !== 'Ada') {
        http_response_code(403);
        echo '<small class="text-danger">Maaf anda tidak memiliki ijin melakukan proses ini</small>';
        exit;
    }
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        echo '<small class="text-danger">Token keamanan tidak valid. Muat ulang halaman dan coba kembali.</small>';
        exit;
    }

    // Validasi ID member dan kumpulkan nilai form yang akan diperbarui.
    $idAnggota = filter_var($_POST['id_anggota'] ?? null, FILTER_VALIDATE_INT);
    if ($idAnggota === false || $idAnggota === null || $idAnggota < 1) {
        echo '<small class="text-danger">ID member tidak valid</small>';
        exit;
    }

    $nama = trim((string)($_POST['nama'] ?? ''));
    $tanggalMasuk = trim((string)($_POST['tanggal_masuk'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $kontak = trim((string)($_POST['kontak'] ?? ''));
    $status = trim((string)($_POST['status'] ?? ''));

    if ($nama === '' || mb_strlen($nama, 'UTF-8') > 255) {
        echo '<small class="text-danger">Nama member wajib diisi dan maksimal 255 karakter</small>';
        exit;
    }

    // Pastikan tanggal yang diterima benar-benar tanggal kalender yang valid.
    $tanggalValid = DateTime::createFromFormat('!Y-m-d', $tanggalMasuk);
    if (!$tanggalValid || $tanggalValid->format('Y-m-d') !== $tanggalMasuk) {
        echo '<small class="text-danger">Tanggal masuk member tidak valid</small>';
        exit;
    }

    if (!in_array($status, ['Aktif', 'Keluar'], true)) {
        echo '<small class="text-danger">Status member tidak valid</small>';
        exit;
    }

    if ($email !== '' && (mb_strlen($email, 'UTF-8') > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        echo '<small class="text-danger">Format email member tidak valid</small>';
        exit;
    }

    if ($kontak !== '' && (strlen($kontak) > 20 || !preg_match('/^[0-9+\-\s]*$/', $kontak))) {
        echo '<small class="text-danger">Kontak maksimal 20 karakter dan hanya boleh berisi angka, spasi, tanda tambah, atau tanda hubung</small>';
        exit;
    }

    // Ambil data lama untuk memastikan member ada dan memeriksa duplikasi.
    $stmtOld = $Conn->prepare("SELECT email, kontak, foto FROM anggota WHERE id_anggota = ? LIMIT 1");
    if ($stmtOld === false) {
        echo '<small class="text-danger">Gagal memeriksa data member</small>';
        exit;
    }
    $stmtOld->bind_param('i', $idAnggota);
    if (!$stmtOld->execute()) {
        $stmtOld->close();
        echo '<small class="text-danger">Gagal membaca data member</small>';
        exit;
    }
    $oldData = $stmtOld->get_result()->fetch_assoc();
    $stmtOld->close();

    if (empty($oldData)) {
        echo '<small class="text-danger">Data member tidak ditemukan</small>';
        exit;
    }

    // Cegah email dan kontak dipakai oleh member lain.
    if ($email !== '' && $email !== (string)($oldData['email'] ?? '')) {
        $stmtEmail = $Conn->prepare("SELECT id_anggota FROM anggota WHERE email = ? AND id_anggota <> ? LIMIT 1");
        if ($stmtEmail === false) {
            echo '<small class="text-danger">Gagal memeriksa email member</small>';
            exit;
        }
        $stmtEmail->bind_param('si', $email, $idAnggota);
        if (!$stmtEmail->execute()) {
            $stmtEmail->close();
            echo '<small class="text-danger">Gagal memeriksa email member</small>';
            exit;
        }
        $emailExists = $stmtEmail->get_result()->num_rows > 0;
        $stmtEmail->close();
        if ($emailExists) {
            echo '<small class="text-danger">Email member yang anda masukan sudah digunakan</small>';
            exit;
        }
    }

    if ($kontak !== '' && $kontak !== (string)($oldData['kontak'] ?? '')) {
        $stmtKontak = $Conn->prepare("SELECT id_anggota FROM anggota WHERE kontak = ? AND id_anggota <> ? LIMIT 1");
        if ($stmtKontak === false) {
            echo '<small class="text-danger">Gagal memeriksa kontak member</small>';
            exit;
        }
        $stmtKontak->bind_param('si', $kontak, $idAnggota);
        if (!$stmtKontak->execute()) {
            $stmtKontak->close();
            echo '<small class="text-danger">Gagal memeriksa kontak member</small>';
            exit;
        }
        $kontakExists = $stmtKontak->get_result()->num_rows > 0;
        $stmtKontak->close();
        if ($kontakExists) {
            echo '<small class="text-danger">Kontak member yang anda masukan sudah digunakan</small>';
            exit;
        }
    }

    // Validasi tipe, MIME, dan ukuran foto sebelum menyimpan upload.
    $fotoBaru = '';
    $fileFoto = $_FILES['foto'] ?? null;
    if ($fileFoto !== null && $fileFoto['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($fileFoto['error'] !== UPLOAD_ERR_OK) {
            echo '<small class="text-danger">Upload foto gagal</small>';
            exit;
        }

        $ekstensi = strtolower(pathinfo($fileFoto['name'], PATHINFO_EXTENSION));
        $mimeFoto = !empty($fileFoto['tmp_name']) ? mime_content_type($fileFoto['tmp_name']) : false;
        $tipeFotoDiizinkan = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif'
        ];

        if (!isset($tipeFotoDiizinkan[$ekstensi]) || $tipeFotoDiizinkan[$ekstensi] !== $mimeFoto) {
            echo '<small class="text-danger">Tipe file hanya boleh JPG, JPEG, PNG, atau GIF</small>';
            exit;
        }
        if ((int)$fileFoto['size'] > 2000000) {
            echo '<small class="text-danger">File foto tidak boleh lebih dari 2 MB</small>';
            exit;
        }

        $fotoBaru = bin2hex(random_bytes(12)) . '.' . $ekstensi;
        $lokasiFotoBaru = '../../assets/img/Anggota/' . $fotoBaru;
        if (!is_uploaded_file($fileFoto['tmp_name']) || !move_uploaded_file($fileFoto['tmp_name'], $lokasiFotoBaru)) {
            echo '<small class="text-danger">Gagal menyimpan foto member</small>';
            exit;
        }
    }

    // Pertahankan foto lama bila pengguna tidak mengunggah foto baru.
    $emailParam = ($email !== '') ? $email : null;
    $kontakParam = ($kontak !== '') ? $kontak : null;
    $fotoParam = ($fotoBaru !== '') ? $fotoBaru : ($oldData['foto'] ?? null);

    $stmtUpdate = $Conn->prepare("UPDATE anggota SET tanggal_masuk = ?, nama = ?, email = ?, kontak = ?, foto = ?, status = ? WHERE id_anggota = ?");
    if ($stmtUpdate === false) {
        if ($fotoBaru !== '') {
            @unlink($lokasiFotoBaru);
        }
        echo '<small class="text-danger">Gagal menyiapkan pembaruan data member</small>';
        exit;
    }

    $stmtUpdate->bind_param('ssssssi', $tanggalMasuk, $nama, $emailParam, $kontakParam, $fotoParam, $status, $idAnggota);
    $updateBerhasil = $stmtUpdate->execute();
    $stmtUpdate->close();

    // Tentukan cabang hasil update dan bersihkan foto lama bila penggantian berhasil.
    if ($updateBerhasil) {
        // Hapus file foto lama hanya setelah penggantian berhasil dan file tidak dipakai member lain.
        if ($fotoBaru !== '') {
            $fotoLama = basename((string)($oldData['foto'] ?? ''));
            if ($fotoLama !== '' && $fotoLama !== 'No-Image.png' && $fotoLama !== $fotoBaru) {
                $stmtCekFotoLama = $Conn->prepare("SELECT COUNT(*) AS jumlah_pemakai FROM anggota WHERE foto = ? AND id_anggota <> ?");
                if ($stmtCekFotoLama !== false) {
                    $stmtCekFotoLama->bind_param('si', $fotoLama, $idAnggota);
                    if ($stmtCekFotoLama->execute()) {
                        $jumlahPemakai = (int)($stmtCekFotoLama->get_result()->fetch_assoc()['jumlah_pemakai'] ?? 0);
                        if ($jumlahPemakai === 0) {
                            $lokasiFotoLama = '../../assets/img/Anggota/' . $fotoLama;
                            if (is_file($lokasiFotoLama)) {
                                @unlink($lokasiFotoLama);
                            }
                        }
                    }
                    $stmtCekFotoLama->close();
                }
            }
        }

        addLog($Conn, $SessionIdAkses, $now, 'Member', 'Edit Member Berhasil');
        echo '<small class="text-success" id="NotifikasiEditAnggotaBerhasil">Success</small>';
    } else {
        if ($fotoBaru !== '') {
            @unlink($lokasiFotoBaru);
        }
        echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan perubahan data member</small>';
    }
?>
