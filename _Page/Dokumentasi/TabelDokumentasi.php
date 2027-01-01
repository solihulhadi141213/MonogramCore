<?php
    // Validasi sesi dan izin membuka daftar dokumentasi
    $KodeIzin   = 'Dokumentasi Sistem';
    $KolomTabel = 5;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiDokumentasi.php";

    // Menu opsi disusun hanya dari tindakan yang diizinkan
    $menu = [['ModalDetailDokumentasi', 'bi-info-circle', 'Detail']];
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Dokumentasi') === 'Ada') {
        $menu[] = ['ModalEditDokumentasi', 'bi-pencil', 'Edit'];
    }
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Hapus Dokumentasi') === 'Ada') {
        $menu[] = ['ModalHapusDokumentasi', 'bi-x', 'Hapus'];
    }

    // Normalisasi filter; parameter pencarian dan urutan dibatasi pada daftar yang diizinkan
    $kolomCari  = ['Judul', 'Kategori', 'CreatBy', 'Deskripsi'];
    $keyword    = is_string($_POST['keyword'] ?? null) ? trim($_POST['keyword']) : '';
    $keyword_by = in_array($_POST['keyword_by'] ?? '', $kolomCari, true) ? [$_POST['keyword_by']] : $kolomCari;
    $OrderBy    = in_array($_POST['OrderBy'] ?? '', ['Judul', 'Kategori', 'CreateAt'], true) ? $_POST['OrderBy'] : 'CreateAt';
    $arah       = ($_POST['ShortBy'] ?? '') === 'ASC' ? 1 : -1;
    $batas      = min(500, max(1, (int)($_POST['batas'] ?? 10)));

    // Saring dan urutkan data dari file JSON
    $daftar = BacaDokumentasi();
    if ($keyword !== '') {
        $daftar = array_filter($daftar, function ($data) use ($keyword, $keyword_by) {
            foreach ($keyword_by as $kolom) {
                if (mb_stripos($data[$kolom], $keyword, 0, 'UTF-8') !== false) {
                    return true;
                }
            }
            return false;
        });
    }
    usort($daftar, fn($a, $b) => $arah * (strnatcasecmp($a[$OrderBy], $b[$OrderBy]) ?: strcmp($a['id'], $b['id'])));

    // Kirim metadata pagination melalui header sesuai FormAjax.tabel
    $JmlHalaman = max(1, (int)ceil(count($daftar) / $batas));
    $page       = min($JmlHalaman, max(1, (int)($_POST['page'] ?? 1)));
    $posisi     = ($page - 1) * $batas;
    header('X-Page-Count: ' . $JmlHalaman);
    header('X-Current-Page: ' . $page);
    if (empty($daftar)) {
        echo '<tr><td colspan="5" class="text-center"><span class="text-danger">Tidak Ada Data Yang Dapat Ditampilkan</span></td></tr>';
        exit;
    }

    // Tampilkan data pada halaman aktif
    foreach (array_slice($daftar, $posisi, $batas) as $i => $data) {
        echo '
            <tr>
                <td align="center">' . ($posisi + $i + 1) . '</td>
                <td align="left" title="' . Esc($data['Kategori']) . '">' . Esc(PotongTeks($data['Kategori'])) . '</td>
                <td align="left"><a href="javascript:void(0);" class="text text-decoration-underline fw-semibold" data-bs-toggle="modal" data-bs-target="#ModalDetailDokumentasi" data-id="' . Esc($data['id']) . '" title="' . Esc($data['Judul']) . '">' . Esc(PotongTeks($data['Judul'])) . '</a></td>
                <td align="left">' . Esc(UtcKeLokal($data['CreateAt'], 'd/m/Y')) . '</td>
                <td align="center">' . TombolOpsi($menu, $data['id']) . '</td>
            </tr>
        ';
    }
?>
