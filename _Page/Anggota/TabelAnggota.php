<?php
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    date_default_timezone_set("Asia/Jakarta");

    // Lindungi endpoint tabel dan siapkan izin untuk opsi per baris.
    if (empty($SessionIdAkses) || IjinAksesSaya($Conn, $SessionIdAkses, 'Daftar Member') !== 'Ada') {
        http_response_code(empty($SessionIdAkses) ? 401 : 403);
        echo '<tr><td colspan="6" class="text-center text-danger">Maaf anda tidak memiliki ijin melakukan proses ini</td></tr>';
        exit;
    }

    $IjinDetailMember = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Member') === 'Ada';
    $IjinEditMember = IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Member') === 'Ada';
    $IjinRiwayatMember = IjinAksesSaya($Conn, $SessionIdAkses, 'Riwayat Member') === 'Ada';
    $IjinHapusMember = IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Member') === 'Ada';

    // Normalisasi parameter pencarian, jumlah baris, dan halaman aktif.
    $keyword_by = !empty($_POST['keyword_by']) ? trim($_POST['keyword_by']) : "";
    $keyword    = !empty($_POST['keyword']) ? trim($_POST['keyword']) : "";
    $batas      = !empty($_POST['batas']) ? max(1, (int)$_POST['batas']) : 10;
    $page       = !empty($_POST['page']) ? max(1, (int)$_POST['page']) : 1;

    // Whitelist kolom pengurutan & pencarian sesuai struktur tabel anggota baru
    $allowedCols = ['id_anggota', 'tanggal_masuk', 'nama', 'email', 'kontak', 'status'];
    $OrderBy = (!empty($_POST['OrderBy']) && in_array($_POST['OrderBy'], $allowedCols, true)) ? $_POST['OrderBy'] : 'id_anggota';
    $ShortBy = (!empty($_POST['ShortBy']) && strtoupper($_POST['ShortBy']) === 'ASC') ? 'ASC' : 'DESC';

    if ($keyword_by !== '' && !in_array($keyword_by, $allowedCols, true)) {
        $keyword_by = '';
    }

    // Bangun kondisi WHERE dengan prepared statement
    $whereSql = "";
    $types    = "";
    $params   = [];

    if ($keyword !== '') {
        $likeKeyword = '%' . $keyword . '%';
        if ($keyword_by === '') {
            $whereSql = "WHERE tanggal_masuk LIKE ? OR nama LIKE ? OR email LIKE ? OR kontak LIKE ? OR status LIKE ?";
            $types    = "sssss";
            $params   = [$likeKeyword, $likeKeyword, $likeKeyword, $likeKeyword, $likeKeyword];
        } else {
            $whereSql = "WHERE `{$keyword_by}` LIKE ?";
            $types    = "s";
            $params   = [$likeKeyword];
        }
    }

    // Hitung total data
    $jml_data = 0;
    $stmtCount = $Conn->prepare("SELECT COUNT(*) AS total FROM anggota {$whereSql}");
    if ($stmtCount !== false) {
        if ($types !== '') {
            $stmtCount->bind_param($types, ...$params);
        }
        $stmtCount->execute();
        $jml_data = (int)($stmtCount->get_result()->fetch_assoc()['total'] ?? 0);
        $stmtCount->close();
    }

    // Batasi halaman yang diminta dan kirim metadata pagination ke browser.
    $JmlHalaman = max(1, (int)ceil($jml_data / $batas));
    $page = min($page, $JmlHalaman);
    $posisi = ($page - 1) * $batas;
    $prev = ($page > 1) ? ($page - 1) : 1;
    $next = ($page < $JmlHalaman) ? ($page + 1) : $page;
    header('X-Page-Count: ' . $JmlHalaman);
    header('X-Current-Page: ' . $page);

    // Tampilkan kondisi kosong atau susun setiap baris sesuai izin pengguna.
    if ($jml_data === 0) {
        echo '
            <tr>
                <td colspan="6" class="text-center">
                    <span class="text-danger">Tidak Ada Data Yang Dapat Ditampilkan</span>
                </td>
            </tr>
        ';
    } else {
        $no = 1 + $posisi;
        $sqlData = "SELECT id_anggota, tanggal_masuk, nama, email, kontak, foto, status FROM anggota {$whereSql} ORDER BY `{$OrderBy}` {$ShortBy} LIMIT ?, ?";
        $stmtData = $Conn->prepare($sqlData);
        if ($stmtData !== false) {
            $dataTypes  = $types . "ii";
            $dataParams = array_merge($params, [$posisi, $batas]);
            $stmtData->bind_param($dataTypes, ...$dataParams);
            $stmtData->execute();
            $result = $stmtData->get_result();

            while ($data = $result->fetch_assoc()) {
                $id_anggota   = (int)$data['id_anggota'];
                $nama         = htmlspecialchars($data['nama'] ?? '-', ENT_QUOTES, 'UTF-8');
                $email        = htmlspecialchars(!empty($data['email']) ? $data['email'] : '-', ENT_QUOTES, 'UTF-8');
                $kontak       = htmlspecialchars(!empty($data['kontak']) ? $data['kontak'] : '-', ENT_QUOTES, 'UTF-8');
                $status       = $data['status'] ?? 'Aktif';
                $TanggalMasuk = !empty($data['tanggal_masuk']) ? date('d/m/Y', strtotime($data['tanggal_masuk'])) : '-';

                $LabelStatus = ($status === "Keluar")
                    ? '<span class="badge bg-danger">Keluar</span>'
                    : '<span class="badge bg-success">Aktif</span>';
                $NamaMember = $IjinDetailMember
                    ? '<a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#ModalDetailAnggota" data-id="'.$id_anggota.'" class="text text-decoration-underline fw-semibold">'.$nama.'</a>'
                    : $nama;
                $MenuOpsi = '';
                if ($IjinDetailMember || $IjinRiwayatMember || $IjinEditMember || $IjinHapusMember) {
                    $MenuOpsi .= '<a class="btn btn-sm btn-outline-secondary btn-floating" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-three-dots-vertical"></i></a>';
                    $MenuOpsi .= '<ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow"><li class="dropdown-header text-start"><h6>Option</h6></li>';
                    if ($IjinDetailMember) {
                        $MenuOpsi .= '<li><a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalDetailAnggota" data-id="'.$id_anggota.'"><i class="bi bi-info-circle"></i> Detail</a></li>';
                    }
                    if ($IjinRiwayatMember) {
                        $MenuOpsi .= '<li><a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalRiwayat" data-id="'.$id_anggota.'"><i class="bi bi-clock-history"></i> Riwayat Transaksi</a></li>';
                    }
                    if ($IjinEditMember) {
                        $MenuOpsi .= '<li><a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalEditAnggota" data-id="'.$id_anggota.'"><i class="bi bi-pencil"></i> Edit</a></li>';
                    }
                    if ($IjinHapusMember) {
                        $MenuOpsi .= '<li><a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalHapusAnggota" data-id="'.$id_anggota.'"><i class="bi bi-x"></i> Hapus</a></li>';
                    }
                    $MenuOpsi .= '</ul>';
                }
                echo '
                    <tr>
                        <td align="center">'.$no.'</td>
                        <td align="left">'.$NamaMember.'</td>
                       <td align="left">'.$kontak.'</td>
                       <td align="left">'.$email.'</td>
                       <td align="left">'.$TanggalMasuk.'</td>
                        <td align="center">'.$MenuOpsi.'</td>
                    </tr>
                ';
                $no++;
            }
            $stmtData->close();
        }
    }
?>
