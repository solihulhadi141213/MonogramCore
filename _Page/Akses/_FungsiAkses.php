<?php
    // Berkas pendukung: kumpulan fungsi bersama untuk fitur Akses, AksesFitur, AksesEntitas, dan MyProfile.
    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }

    // Mengamankan teks sebelum ditampilkan pada HTML
    function Esc($teks) {
        return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
    }

    // Menyiapkan token CSRF untuk form perubahan data
    function TokenCsrf() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return Esc($_SESSION['csrf_token']);
    }

    // Menampilkan pesan kegagalan lalu menghentikan proses
    function PesanGagal($pesan) {
        echo '<div class="alert alert-danger mb-0" role="alert"><small>' . Esc($pesan) . '</small></div>';
        exit;
    }

    // Menampilkan penanda berhasil yang dibaca oleh JavaScript
    function PesanBerhasil($id, $peringatan = '') {
        echo '<small class="text-success" id="' . $id . 'Berhasil">Success</small>';
        // Peringatan diteruskan ke fungsi berhasil pada FormAjax.form
        echo $peringatan === '' ? '' : '<small class="pesan-peringatan">' . Esc($peringatan) . '</small>';
        exit;
    }

    // Mencatat detail error pada log server, pengguna hanya menerima pesan umum
    function PesanErrorServer($konteks, $error) {
        error_log($konteks . ': ' . $error->getMessage());
        PesanGagal('Terjadi kesalahan pada server saat memproses data. Silakan coba kembali.');
    }

    // Mengambil input teks wajib dengan batas panjang dan tanpa karakter HTML
    function AmbilTeks($kunci, $label, $maksimal, $minimal = 1, $karakterDitolak = '<>"') {
        $nilai = is_string($_POST[$kunci] ?? null) ? trim($_POST[$kunci]) : '';
        if ($nilai === '') {
            PesanGagal($label . ' tidak boleh kosong.');
        }
        $panjang = mb_strlen($nilai, 'UTF-8');
        if ($panjang < $minimal || $panjang > $maksimal) {
            PesanGagal($label . ' harus terdiri dari ' . $minimal . ' sampai ' . $maksimal . ' karakter.');
        }
        if (strpbrk($nilai, $karakterDitolak) !== false) {
            PesanGagal($label . ' tidak boleh memuat karakter ' . implode(' ', str_split($karakterDitolak)));
        }
        return $nilai;
    }

    // Mengambil satu baris data berdasarkan kunci; nama tabel dan kolom hanya berasal dari kode program
    function AmbilBaris($Conn, $tabel, $kolom, $nilai) {
        $stmt = $Conn->prepare("SELECT * FROM `{$tabel}` WHERE `{$kolom}` = ? LIMIT 1");
        $stmt->bind_param("s", $nilai);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $data;
    }

    // Mengambil data dari ID yang dikirim form, proses berhenti jika tidak ditemukan
    function AmbilDataWajib($Conn, $tabel, $kolom, $label) {
        $nilai = is_string($_POST[$kolom] ?? null) ? $_POST[$kolom] : '';
        $data  = $nilai === '' ? null : AmbilBaris($Conn, $tabel, $kolom, $nilai);
        if (empty($data)) {
            PesanGagal($label . ' tidak ditemukan.');
        }
        return $data;
    }

    // Memeriksa apakah nilai sudah dipakai oleh data lain
    function SudahDipakai($Conn, $tabel, $kolom, $nilai, $kolomId, $idDikecualikan = '') {
        $stmt = $Conn->prepare("SELECT 1 FROM `{$tabel}` WHERE `{$kolom}` = ? AND `{$kolomId}` <> ? LIMIT 1");
        $stmt->bind_param("ss", $nilai, $idDikecualikan);
        $stmt->execute();
        $ada = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $ada;
    }

    // Mengambil satu halaman data tabel sesuai filter dan mengirim metadata pagination melalui header
    // $tabel juga menerima subquery dari kode program, contoh: (SELECT ... JOIN ...), agar kolom tabel lain ikut dicari
    // $kondisi adalah syarat SQL tambahan dari kode program; $kolomUrut adalah kolom yang boleh diurutkan tetapi tidak dicari
    function DataTabel($Conn, $select, $tabel, $kolomCari, $kolomId, $jumlahKolom, $kondisi = '', $kolomUrut = []) {
        // Normalisasi filter; kolom pencarian dan urutan dibatasi pada daftar yang diizinkan
        $keyword    = is_string($_POST['keyword'] ?? null) ? trim($_POST['keyword']) : '';
        $keyword_by = in_array($_POST['keyword_by'] ?? '', $kolomCari, true) ? $_POST['keyword_by'] : '';
        $OrderBy    = in_array($_POST['OrderBy'] ?? '', array_merge($kolomCari, $kolomUrut), true) ? $_POST['OrderBy'] : $kolomId;
        $ShortBy    = ($_POST['ShortBy'] ?? '') === 'ASC' ? 'ASC' : 'DESC';
        $batas      = min(500, max(1, (int)($_POST['batas'] ?? 10)));
        $page       = max(1, (int)($_POST['page'] ?? 1));

        // Susun kondisi pencarian
        $sumber = $tabel[0] === '(' ? $tabel : "`{$tabel}`";
        $syarat = $kondisi === '' ? [] : [$kondisi];
        $params = [];
        if ($keyword !== '') {
            $kolomDicari = $keyword_by !== '' ? [$keyword_by] : $kolomCari;
            $syarat[] = '(' . implode(' OR ', array_map(fn($kolom) => "t.`{$kolom}` LIKE ?", $kolomDicari)) . ')';
            $params   = array_fill(0, count($kolomDicari), '%' . addcslashes($keyword, '%_\\') . '%');
        }
        $where = $syarat ? 'WHERE ' . implode(' AND ', $syarat) : '';
        $types = str_repeat('s', count($params));

        // Hitung total data untuk pagination
        $stmt = $Conn->prepare("SELECT COUNT(*) AS total FROM {$sumber} t {$where}");
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $total = (int)$stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();
        $JmlHalaman = max(1, (int)ceil($total / $batas));
        $page       = min($page, $JmlHalaman);
        $posisi     = ($page - 1) * $batas;
        header('X-Page-Count: ' . $JmlHalaman);
        header('X-Current-Page: ' . $page);
        if ($total === 0) {
            echo '<tr><td colspan="' . $jumlahKolom . '" class="text-center"><span class="text-danger">Tidak Ada Data Yang Dapat Ditampilkan</span></td></tr>';
            exit;
        }

        // Ambil data pada halaman aktif, setiap baris diberi nomor urut
        $stmt = $Conn->prepare("SELECT {$select} FROM {$sumber} t {$where} ORDER BY t.`{$OrderBy}` {$ShortBy}, t.`{$kolomId}` DESC LIMIT ?, ?");
        $params[] = $posisi;
        $params[] = $batas;
        $stmt->bind_param($types . 'ii', ...$params);
        $stmt->execute();
        $baris = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        foreach ($baris as $i => $data) {
            $baris[$i]['no'] = $posisi + $i + 1;
        }
        return $baris;
    }

    // Menyusun tombol opsi pada baris tabel; setiap menu berisi [modal, ikon, label]
    function TombolOpsi($menu, $id) {
        if (empty($menu)) {
            return '';
        }
        $html = '<a class="btn btn-sm btn-outline-secondary btn-floating" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false" title="Opsi"><i class="bi bi-three-dots-vertical"></i></a>'
            . '<ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow"><li class="dropdown-header text-start"><h6>Option</h6></li>';
        foreach ($menu as [$modal, $ikon, $label]) {
            // Nama yang diawali titik adalah kelas tombol yang ditangani JavaScript, bukan ID modal
            $aksi  = $modal[0] === '.' ? 'class="dropdown-item ' . substr($modal, 1) . '"' : 'class="dropdown-item" data-bs-toggle="modal" data-bs-target="#' . $modal . '"';
            $html .= '<li><a ' . $aksi . ' href="javascript:void(0)" data-id="' . Esc($id) . '"><i class="bi ' . $ikon . '"></i> ' . $label . '</a></li>';
        }
        return $html . '</ul>';
    }

    // Menampilkan pasangan label dan nilai; $nilaiHtml harus sudah diamankan oleh pemanggil
    function BarisDetail($label, $nilaiHtml) {
        echo '
            <div class="row mb-3">
                <div class="col-4">' . Esc($label) . '</div>
                <div class="col-8"><span class="text text-muted text-break">' . $nilaiHtml . '</span></div>
            </div>
        ';
    }

    // Menyensor tiga karakter terakhir nomor kontak atau rekening, contoh: 1234***
    function SensorNomor($nomor) {
        $nomor = trim((string)$nomor);
        return $nomor === '' ? '-' : mb_substr($nomor, 0, -3, 'UTF-8') . '***';
    }

    // Menyusun pilihan Select2 dari nilai yang sudah dipakai pada sebuah kolom; nama tabel dan kolom hanya dari kode program
    function OpsiDariKolom($Conn, $tabel, $kolom, $terpilih) {
        $terpilih = (string)$terpilih;
        $daftar   = array_column($Conn->query("SELECT DISTINCT `{$kolom}` AS nilai FROM `{$tabel}` WHERE `{$kolom}` <> '' ORDER BY nilai ASC")->fetch_all(MYSQLI_ASSOC), 'nilai');
        // DISTINCT menyatukan huruf besar dan kecil, jadi nilai milik data ini dipastikan tetap ada
        if ($terpilih !== '' && !in_array($terpilih, $daftar, true)) {
            array_unshift($daftar, $terpilih);
        }
        $html = '<option value=""></option>';
        foreach ($daftar as $nilai) {
            $html .= '<option value="' . Esc($nilai) . '"' . ($nilai === $terpilih ? ' selected' : '') . '>' . Esc($nilai) . '</option>';
        }
        return $html;
    }

    // Mengambil daftar ID fitur bawaan sebuah level akses
    function FiturEntitas($Conn, $uuid) {
        $stmt = $Conn->prepare("SELECT id_akses_fitur FROM akses_referensi WHERE uuid_akses_entitas = ?");
        $stmt->bind_param("s", $uuid);
        $stmt->execute();
        $daftar = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id_akses_fitur');
        $stmt->close();
        return $daftar;
    }

    // Mengambil daftar ID fitur yang diizinkan untuk sebuah akun
    function FiturAkun($Conn, $id_akses) {
        $stmt = $Conn->prepare("SELECT id_akses_fitur FROM akses_ijin WHERE id_akses = ?");
        $stmt->bind_param("i", $id_akses);
        $stmt->execute();
        $daftar = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id_akses_fitur');
        $stmt->close();
        return $daftar;
    }

    // Mengambil ID fitur dari checklist form dan memastikan semuanya terdaftar
    function AmbilFiturDipilih($Conn) {
        $rules  = is_array($_POST['rules'] ?? null) ? $_POST['rules'] : [];
        $daftar = array_values(array_unique(array_map(fn($id) => is_scalar($id) ? (int)$id : 0, $rules)));
        if (empty($daftar)) {
            PesanGagal('Pilih setidaknya satu fitur yang bisa diakses.');
        }
        $terdaftar = array_column($Conn->query("SELECT id_akses_fitur FROM akses_fitur")->fetch_all(MYSQLI_ASSOC), 'id_akses_fitur');
        if (array_diff($daftar, $terdaftar)) {
            PesanGagal('Sebagian fitur tidak ditemukan. Muat ulang halaman dan coba kembali.');
        }
        return $daftar;
    }

    // Mengganti seluruh izin sebuah akun; dijalankan di dalam transaksi oleh pemanggil
    function GantiIzinAkun($Conn, $id_akses, $daftarFitur) {
        $stmt = $Conn->prepare("DELETE FROM akses_ijin WHERE id_akses = ?");
        $stmt->bind_param("i", $id_akses);
        $stmt->execute();
        $stmt->close();
        $stmt = $Conn->prepare("INSERT INTO akses_ijin (id_akses, id_akses_fitur, kode, nama, kategori) SELECT ?, id_akses_fitur, kode, nama, kategori FROM akses_fitur WHERE id_akses_fitur = ?");
        foreach ($daftarFitur as $id_akses_fitur) {
            $stmt->bind_param("ii", $id_akses, $id_akses_fitur);
            $stmt->execute();
        }
        $stmt->close();
    }

    // Mengganti seluruh fitur bawaan sebuah level; dijalankan di dalam transaksi oleh pemanggil
    function GantiFiturEntitas($Conn, $uuid, $daftarFitur) {
        $stmt = $Conn->prepare("DELETE FROM akses_referensi WHERE uuid_akses_entitas = ?");
        $stmt->bind_param("s", $uuid);
        $stmt->execute();
        $stmt->close();
        $stmt = $Conn->prepare("INSERT INTO akses_referensi (uuid_akses_entitas, id_akses_fitur) VALUES (?, ?)");
        foreach ($daftarFitur as $id_akses_fitur) {
            $stmt->bind_param("si", $uuid, $id_akses_fitur);
            $stmt->execute();
        }
        $stmt->close();
    }

    // Menampilkan daftar fitur di dalam area gulir agar modal tidak memanjang
    function TampilDaftarFiturGulir($Conn, $dipilih, $prefix = '') {
        echo '<div class="area-gulir" tabindex="0" role="region" aria-label="Daftar fitur">';
        TampilDaftarFitur($Conn, $dipilih, $prefix);
        echo '</div>';
    }

    // Menampilkan daftar fitur per kategori, sebagai checklist form atau sebagai informasi saja
    function TampilDaftarFitur($Conn, $dipilih, $prefix = '') {
        // $prefix membedakan ID input antar form; tanpa $prefix daftar tampil hanya untuk dibaca
        $bisaDiubah = $prefix !== '';
        $dipilih    = array_flip($dipilih);
        $kelompok   = [];
        foreach ($Conn->query("SELECT id_akses_fitur, nama, kategori, keterangan FROM akses_fitur ORDER BY kategori ASC, nama ASC") as $fitur) {
            $kelompok[$fitur['kategori']][] = $fitur;
        }
        if (empty($kelompok)) {
            echo '<div class="alert alert-warning mb-0"><small>Belum ada data fitur aplikasi. Tambahkan fitur aplikasi terlebih dahulu.</small></div>';
            return;
        }
        echo '<table class="table table-hover align-middle mb-0 tabel-daftar-fitur"><thead><tr><th class="text-center">No</th><th>Kategori/Fitur</th><th class="text-center">' . ($bisaDiubah ? 'Pilih' : 'Izin') . '</th></tr></thead><tbody>';
        $noKategori = 1;
        foreach ($kelompok as $kategori => $daftar) {
            // Baris kategori, beserta checkbox untuk memilih semua fitur di dalamnya
            $jumlahDipilih = count(array_filter($daftar, fn($fitur) => isset($dipilih[$fitur['id_akses_fitur']])));
            $idKategori    = $prefix . 'Kategori' . $noKategori;
            echo '<tr><td class="text-center"><b>' . $noKategori . '</b></td>';
            if ($bisaDiubah) {
                echo '<td><label for="' . $idKategori . '"><b>' . Esc($kategori) . '</b></label></td>';
                echo '<td class="text-center"><input type="checkbox" class="form-check-input pilih-kategori" id="' . $idKategori . '" data-kategori="' . $noKategori . '"' . ($jumlahDipilih === count($daftar) ? ' checked' : '') . '></td></tr>';
            } else {
                echo '<td><b>' . Esc($kategori) . '</b></td><td class="text-center"><small class="text-muted">' . $jumlahDipilih . '/' . count($daftar) . '</small></td></tr>';
            }

            // Baris setiap fitur
            foreach ($daftar as $i => $fitur) {
                $id      = (int)$fitur['id_akses_fitur'];
                $aktif   = isset($dipilih[$id]);
                $idFitur = $prefix . 'Fitur' . $id;
                $nama    = $bisaDiubah ? '<label for="' . $idFitur . '">' . Esc($fitur['nama']) . '</label>' : Esc($fitur['nama']);
                echo '<tr><td class="text-center"><small>' . $noKategori . '.' . ($i + 1) . '</small></td>';
                echo '<td>' . $nama . '<br><small class="text-muted">' . Esc($fitur['keterangan']) . '</small></td><td class="text-center">';
                if ($bisaDiubah) {
                    echo '<input type="checkbox" class="form-check-input pilih-fitur" name="rules[]" id="' . $idFitur . '" data-kategori="' . $noKategori . '" value="' . $id . '"' . ($aktif ? ' checked' : '') . '>';
                } elseif ($aktif) {
                    echo '<i class="bi bi-check-circle text-success" title="Diizinkan"></i><span class="visually-hidden">Diizinkan</span>';
                } else {
                    echo '<i class="bi bi-x text-danger" title="Tidak diizinkan"></i><span class="visually-hidden">Tidak diizinkan</span>';
                }
                echo '</td></tr>';
            }
            $noKategori++;
        }
        echo '</tbody></table>';
    }

    // Menampilkan pilihan level akses dari tabel akses_entitas
    function OpsiLevelAkses($Conn, $terpilih = '') {
        $html = '<option value="">Pilih</option>';
        foreach ($Conn->query("SELECT akses FROM akses_entitas ORDER BY akses ASC") as $data) {
            $html .= '<option value="' . Esc($data['akses']) . '"' . ($data['akses'] === $terpilih ? ' selected' : '') . '>' . Esc($data['akses']) . '</option>';
        }
        return $html;
    }

    // Mengambil level akses yang dipilih dan memastikan level tersebut terdaftar
    function AmbilLevelDipilih($Conn) {
        $akses = is_string($_POST['akses'] ?? null) ? $_POST['akses'] : '';
        $level = $akses === '' ? null : AmbilBaris($Conn, 'akses_entitas', 'akses', $akses);
        if (empty($level)) {
            PesanGagal('Level akses belum dipilih atau tidak ditemukan.');
        }
        return $level;
    }

    // Memvalidasi nama, kontak, dan email akun; $id_akses dikecualikan dari pemeriksaan duplikat
    function AmbilIdentitasAkun($Conn, $id_akses = 0) {
        $nama   = AmbilTeks('nama_akses', 'Nama', 100);
        $kontak = AmbilTeks('kontak_akses', 'Nomor kontak', 20, 6);
        $email  = AmbilTeks('email_akses', 'Email', 255, 1, '<>"\'&\\');
        if (!ctype_digit($kontak)) {
            PesanGagal('Nomor kontak hanya boleh berisi angka.');
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            PesanGagal('Format email tidak valid.');
        }
        if (SudahDipakai($Conn, 'akses', 'kontak_akses', $kontak, 'id_akses', (string)$id_akses)) {
            PesanGagal('Nomor kontak tersebut sudah terdaftar.');
        }
        if (SudahDipakai($Conn, 'akses', 'email_akses', $email, 'id_akses', (string)$id_akses)) {
            PesanGagal('Email tersebut sudah digunakan.');
        }
        return [$nama, $kontak, $email];
    }

    // Menyimpan perubahan nama, kontak, dan email akun
    function SimpanIdentitasAkun($Conn, $id_akses) {
        [$nama, $kontak, $email] = AmbilIdentitasAkun($Conn, $id_akses);
        $now  = WaktuUtc();
        $stmt = $Conn->prepare("UPDATE akses SET nama_akses = ?, kontak_akses = ?, email_akses = ?, datetime_update = ? WHERE id_akses = ?");
        $stmt->bind_param("ssssi", $nama, $kontak, $email, $now, $id_akses);
        $stmt->execute();
        $stmt->close();
    }

    // Memvalidasi password baru beserta konfirmasinya
    function AmbilPasswordBaru() {
        $galat = PeriksaPasswordBaru($_POST['password1'] ?? null, $_POST['password2'] ?? null);
        if ($galat !== '') {
            PesanGagal($galat);
        }
        return $_POST['password1'];
    }

    // Lokasi penyimpanan foto pengguna
    function FolderFotoAkun() {
        return __DIR__ . '/../../assets/img/User/';
    }

    // Memeriksa satu file foto kiriman (maksimal 2 MB) dan mengembalikan ekstensinya; string kosong jika tidak ada file
    function PeriksaFileFoto($File, $terimaWebp = false) {
        if ($File === null || $File['error'] === UPLOAD_ERR_NO_FILE) {
            return '';
        }
        if (is_array($File['error'])) {
            PesanGagal('Kiriman file foto tidak valid.');
        }
        if ($File['error'] === UPLOAD_ERR_INI_SIZE || $File['error'] === UPLOAD_ERR_FORM_SIZE || $File['size'] > 2 * 1024 * 1024) {
            PesanGagal('Ukuran foto maksimal 2 MB.');
        }
        if ($File['error'] !== UPLOAD_ERR_OK || $File['size'] <= 0 || !is_uploaded_file($File['tmp_name'])) {
            PesanGagal('Foto gagal diupload. Silakan coba kembali.');
        }

        // Tentukan format dari isi file, bukan dari nama atau tipe kiriman pengguna
        $Format = [
            'image/jpeg' => ['jpg', IMAGETYPE_JPEG],
            'image/png'  => ['png', IMAGETYPE_PNG],
            'image/gif'  => ['gif', IMAGETYPE_GIF]
        ];
        if ($terimaWebp) {
            $Format['image/webp'] = ['webp', IMAGETYPE_WEBP];
        }
        $TipeMime = mime_content_type($File['tmp_name']);
        $Info     = @getimagesize($File['tmp_name']);
        if (!isset($Format[$TipeMime]) || $Info === false || $Info[2] !== $Format[$TipeMime][1]) {
            PesanGagal('Format foto hanya boleh JPG, JPEG, PNG, ' . ($terimaWebp ? 'WEBP, ' : '') . 'atau GIF.');
        }
        return $Format[$TipeMime][0];
    }

    // Memvalidasi lalu menyimpan foto dengan nama acak; mengembalikan string kosong jika tidak ada file
    function UploadFotoAkun() {
        $File     = $_FILES['image_akses'] ?? null;
        $ekstensi = PeriksaFileFoto($File);
        if ($ekstensi === '') {
            return '';
        }
        $nama = bin2hex(random_bytes(16)) . '.' . $ekstensi;
        if (!move_uploaded_file($File['tmp_name'], FolderFotoAkun() . $nama)) {
            PesanGagal('Foto gagal disimpan pada server.');
        }
        return $nama;
    }

    // Menghapus file foto, kecuali foto bawaan aplikasi
    function HapusFotoAkun($nama) {
        $nama = basename((string)$nama);
        if ($nama !== '' && $nama !== 'No-Image.png' && is_file(FolderFotoAkun() . $nama)) {
            @unlink(FolderFotoAkun() . $nama);
        }
    }

    // Mengganti foto akun dan menghapus foto lama setelah database berhasil diperbarui
    function GantiFotoAkun($Conn, $akun) {
        $fotoBaru = UploadFotoAkun();
        if ($fotoBaru === '') {
            PesanGagal('Silakan pilih file foto terlebih dahulu.');
        }
        try {
            $now  = WaktuUtc();
            $stmt = $Conn->prepare("UPDATE akses SET image_akses = ?, datetime_update = ? WHERE id_akses = ?");
            $stmt->bind_param("ssi", $fotoBaru, $now, $akun['id_akses']);
            $stmt->execute();
            $stmt->close();
        } catch (Throwable $e) {
            HapusFotoAkun($fotoBaru);
            throw $e;
        }
        HapusFotoAkun($akun['image_akses']);
    }

    // Alamat foto akun, memakai foto bawaan jika kosong
    function UrlFotoAkun($nama) {
        return 'assets/img/User/' . Esc(rawurlencode(empty($nama) ? 'No-Image.png' : $nama));
    }

    // Menampilkan foto akun berbentuk bulat
    function TampilFotoAkun($nama) {
        echo '<div class="text-center mb-4"><img src="' . UrlFotoAkun($nama) . '" alt="Foto pengguna" class="rounded-circle border" style="width: 140px; height: 140px; object-fit: cover;"></div>';
    }

    // Menampilkan field nama, kontak, dan email akun
    function FieldIdentitasAkun($prefix, $akun = []) {
        $daftar = [
            ['nama_akses', 'Nama Lengkap', 'text', 'maxlength="100"'],
            ['kontak_akses', 'Nomor Kontak', 'text', 'inputmode="numeric" minlength="6" maxlength="20" placeholder="0812xxxxxxxx"'],
            ['email_akses', 'Alamat Email', 'email', 'maxlength="255" placeholder="email@domain.com"']
        ];
        foreach ($daftar as [$nama, $label, $tipe, $atribut]) {
            echo '
                <div class="row mb-3">
                    <div class="col-md-12">
                        <label for="' . $prefix . $nama . '">' . $label . '</label>
                        <input type="' . $tipe . '" name="' . $nama . '" id="' . $prefix . $nama . '" class="form-control" value="' . Esc($akun[$nama] ?? '') . '" ' . $atribut . ' required>
                    </div>
                </div>
            ';
        }
    }

    // Menampilkan field password baru dan konfirmasinya
    // Menampilkan field password baru; $mintaLama menambahkan password lama untuk pengguna yang mengubah passwordnya sendiri
    function FieldPasswordAkun($prefix, $mintaLama = false) {
        $daftar = ($mintaLama ? ['password_lama' => 'Password Lama'] : []) + ['password1' => 'Password Baru', 'password2' => 'Ulangi Password'];
        foreach ($daftar as $nama => $label) {
            // Password lama tidak dibatasi panjangnya karena dapat dibuat dengan aturan sebelumnya
            $atribut = $nama === 'password_lama' ? 'autocomplete="current-password"' : 'minlength="' . MINIMAL_PASSWORD . '" maxlength="' . MAKSIMAL_PASSWORD . '" autocomplete="new-password"';
            echo '
                <div class="row mb-3">
                    <div class="col-md-12">
                        <label for="' . $prefix . $nama . '">' . $label . '</label>
                        <input type="password" name="' . $nama . '" id="' . $prefix . $nama . '" class="form-control input-password" ' . $atribut . ' required>
                    </div>
                </div>
            ';
        }
        echo '
            <div class="row mb-3">
                <div class="col-md-12">
                    <small class="d-block mb-2">' . ATURAN_PASSWORD . '</small>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input tampilkan-password" id="' . $prefix . 'tampilkan">
                        <label class="form-check-label" for="' . $prefix . 'tampilkan"><small>Tampilkan Password</small></label>
                    </div>
                </div>
            </div>
        ';
    }

    // Menampilkan dropzone foto
    function FieldFotoAkun($id, $wajib = false) {
        echo '
            <div class="row mb-3">
                <div class="col-md-12">
                    <label for="' . $id . '">Foto Profil' . ($wajib ? '' : ' (opsional)') . '</label>
                    <label class="upload-dropzone" for="' . $id . '">
                        <input type="file" name="image_akses" id="' . $id . '" class="upload-dropzone__input" accept="image/jpeg,image/png,image/gif">
                        <i class="bi bi-cloud-arrow-up upload-dropzone__icon" aria-hidden="true"></i>
                        <span class="upload-dropzone__title">Seret foto ke sini atau klik untuk memilih</span>
                        <small class="upload-dropzone__description">File foto maksimal 2 MB (JPG, JPEG, PNG, dan GIF)</small>
                        <small class="upload-dropzone__filename">Belum ada foto dipilih</small>
                    </label>
                </div>
            </div>
        ';
    }
?>
