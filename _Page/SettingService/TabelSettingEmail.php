<?php
    // Validasi sesi dan izin membuka daftar pengaturan email.
    $KodeIzin = 'Pengaturan Email Gateway';
    include "_ValidasiRequest.php";
    $IjinDetail = IjinAksesSaya($Conn, $SessionIdAkses, 'Detail Email Gateway') === 'Ada';
    $IjinEdit   = IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Email Gateway') === 'Ada';
    $IjinHapus  = IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Email Gateway') === 'Ada';

    // Normalisasi parameter pencarian, jumlah baris, dan halaman aktif.
    $keyword_by = (string)($_POST['keyword_by'] ?? '');
    $keyword    = trim((string)($_POST['keyword'] ?? ''));
    $batas      = min(500, max(1, (int)($_POST['batas'] ?? 10)));
    $page       = max(1, (int)($_POST['page'] ?? 1));

    // Batasi kolom pengurutan dan pencarian pada daftar yang diizinkan.
    $KolomCari = ['email_gateway', 'nama_pengirim', 'url_provider', 'port_gateway', 'status'];
    $OrderBy   = in_array($_POST['OrderBy'] ?? '', $KolomCari, true) ? $_POST['OrderBy'] : 'id_setting_email_gateway';
    $ShortBy   = strtoupper((string)($_POST['ShortBy'] ?? '')) === 'ASC' ? 'ASC' : 'DESC';

    // Bangun kondisi pencarian dengan prepared statement.
    $whereSql = "";
    $types    = "";
    $params   = [];
    if ($keyword !== '') {
        if ($keyword_by === 'status') {
            $whereSql = "WHERE status = ?";
            $types    = "i";
            $params   = [(int)$keyword];
        } elseif (in_array($keyword_by, $KolomCari, true)) {
            $whereSql = "WHERE `{$keyword_by}` LIKE ?";
            $types    = "s";
            $params   = ['%' . $keyword . '%'];
        } else {
            $whereSql = "WHERE email_gateway LIKE ? OR nama_pengirim LIKE ? OR url_provider LIKE ? OR port_gateway LIKE ?";
            $types    = "ssss";
            $params   = array_fill(0, 4, '%' . $keyword . '%');
        }
    }

    // Hitung total data untuk pagination.
    $jml_data = 0;
    $stmtCount = $Conn->prepare("SELECT COUNT(*) AS total FROM setting_email_gateway {$whereSql}");
    if ($stmtCount !== false) {
        if ($types !== '') {
            $stmtCount->bind_param($types, ...$params);
        }
        $stmtCount->execute();
        $jml_data = (int)($stmtCount->get_result()->fetch_assoc()['total'] ?? 0);
        $stmtCount->close();
    }
    $JmlHalaman = max(1, (int)ceil($jml_data / $batas));
    $page       = min($page, $JmlHalaman);
    $posisi     = ($page - 1) * $batas;
    header('X-Page-Count: ' . $JmlHalaman);
    header('X-Current-Page: ' . $page);

    // Tampilkan kondisi kosong.
    if ($jml_data === 0) {
        echo '<tr><td colspan="6" class="text-center"><span class="text-danger">Tidak Ada Data Yang Dapat Ditampilkan</span></td></tr>';
        exit;
    }

    // Susun setiap baris sesuai izin pengguna.
    $stmtData = $Conn->prepare("SELECT id_setting_email_gateway, email_gateway, nama_pengirim, url_provider, port_gateway, status FROM setting_email_gateway {$whereSql} ORDER BY `{$OrderBy}` {$ShortBy}, id_setting_email_gateway DESC LIMIT ?, ?");
    if ($stmtData === false) {
        exit;
    }
    $params[] = $posisi;
    $params[] = $batas;
    $stmtData->bind_param($types . "ii", ...$params);
    $stmtData->execute();
    $result = $stmtData->get_result();
    $no = $posisi + 1;
    while ($data = $result->fetch_assoc()) {
        $id       = (int)$data['id_setting_email_gateway'];
        $email    = htmlspecialchars($data['email_gateway'] ?? '-', ENT_QUOTES, 'UTF-8');
        $nama     = htmlspecialchars($data['nama_pengirim'] ?? '-', ENT_QUOTES, 'UTF-8');
        $provider = htmlspecialchars(($data['url_provider'] ?? '-') . ':' . ($data['port_gateway'] ?? '-'), ENT_QUOTES, 'UTF-8');
        $label    = (int)$data['status'] === 1 ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Tidak Aktif</span>';
        if ($IjinDetail) {
            $email = '<a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#ModalDetailEmail" data-id="' . $id . '" class="text text-decoration-underline fw-semibold">' . $email . '</a>';
        }

        // Susun menu opsi hanya dari tindakan yang diizinkan.
        $menu = '';
        if ($IjinDetail) {
            $menu .= '<li><a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalDetailEmail" data-id="' . $id . '"><i class="bi bi-info-circle"></i> Detail</a></li>';
        }
        if ($IjinEdit) {
            $menu .= '<li><a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalEditEmail" data-id="' . $id . '"><i class="bi bi-pencil"></i> Edit</a></li>';
        }
        if ($IjinHapus) {
            $menu .= '<li><a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalHapusEmail" data-id="' . $id . '"><i class="bi bi-x"></i> Hapus</a></li>';
        }
        if ($menu !== '') {
            $menu = '<a class="btn btn-sm btn-outline-secondary btn-floating" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-three-dots-vertical"></i></a>
                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow"><li class="dropdown-header text-start"><h6>Option</h6></li>' . $menu . '</ul>';
        }
        echo '
            <tr>
                <td align="center">' . $no . '</td>
                <td align="left">' . $email . '</td>
                <td align="left">' . $nama . '</td>
                <td align="left">' . $provider . '</td>
                <td align="left">' . $label . '</td>
                <td align="center">' . $menu . '</td>
            </tr>
        ';
        $no++;
    }
    $stmtData->close();
?>
