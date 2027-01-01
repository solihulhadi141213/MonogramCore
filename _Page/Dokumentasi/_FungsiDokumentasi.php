<?php
    // Berkas pendukung: penyimpanan JSON, pencarian data, dan penyaringan HTML untuk fitur Dokumentasi.
    if (!function_exists('TokenCsrf')) {
        http_response_code(404);
        exit;
    }
    const FILE_DOKUMENTASI = __DIR__ . '/IndexDokumentasi.json';

    // Mengubah isi file menjadi daftar dokumentasi; file rusak menghentikan proses agar tidak tertimpa
    function UraiDokumentasi($json) {
        if (trim((string)$json) === '') {
            return [];
        }
        $daftar = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($daftar) || !array_is_list($daftar)) {
            throw new RuntimeException('Struktur IndexDokumentasi.json tidak valid');
        }
        // Isi konten selalu diurutkan berdasarkan parameter order
        foreach ($daftar as $i => $data) {
            $konten = $data['Content'] ?? [];
            usort($konten, fn($a, $b) => $a['order'] <=> $b['order']);
            $daftar[$i]['Content'] = $konten;
        }
        return $daftar;
    }

    // Membaca seluruh dokumentasi; menunggu jika file sedang ditulis
    function BacaDokumentasi() {
        try {
            if (!is_file(FILE_DOKUMENTASI)) {
                return [];
            }
            $file = fopen(FILE_DOKUMENTASI, 'rb');
            if ($file === false || !flock($file, LOCK_SH)) {
                throw new RuntimeException('IndexDokumentasi.json tidak dapat dibaca');
            }
            $json = stream_get_contents($file);
            fclose($file);
            return UraiDokumentasi($json);
        } catch (Throwable $e) {
            PesanErrorServer('Baca dokumentasi', $e);
        }
    }

    // Mengubah dokumentasi: file dikunci sejak dibaca sampai ditulis agar perubahan pengguna lain tidak hilang
    // $ubah menerima daftar terbaru dan mengembalikan daftar baru; PesanGagal() di dalamnya membatalkan penyimpanan
    function UbahDokumentasi($ubah) {
        try {
            $file = fopen(FILE_DOKUMENTASI, 'c+b');
            if ($file === false || !flock($file, LOCK_EX)) {
                throw new RuntimeException('IndexDokumentasi.json tidak dapat dikunci');
            }
            $daftar = $ubah(UraiDokumentasi(stream_get_contents($file)));

            // Nomor urut konten disusun ulang mulai dari 1
            foreach ($daftar as $i => $data) {
                foreach ($data['Content'] as $j => $konten) {
                    $daftar[$i]['Content'][$j]['order'] = $j + 1;
                }
            }
            $json = json_encode(array_values($daftar), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
            rewind($file);
            if (fwrite($file, $json) !== strlen($json) || !ftruncate($file, strlen($json)) || !fflush($file)) {
                throw new RuntimeException('IndexDokumentasi.json gagal ditulis');
            }
            fclose($file);
        } catch (Throwable $e) {
            PesanErrorServer('Simpan dokumentasi', $e);
        }
    }

    // Mencari posisi dokumentasi berdasarkan ID, proses berhenti jika tidak ditemukan
    function PosisiDokumentasi($daftar, $id) {
        $posisi = is_scalar($id) ? array_search((string)$id, array_column($daftar, 'id'), true) : false;
        if ($posisi === false) {
            PesanGagal('Dokumentasi tidak ditemukan.');
        }
        return $posisi;
    }

    // Mengambil satu dokumentasi dari ID yang dikirim form
    function AmbilDokumentasiWajib($id) {
        $daftar = BacaDokumentasi();
        return $daftar[PosisiDokumentasi($daftar, $id)];
    }

    // Mencari posisi baris konten; sidik isi memastikan baris belum diubah atau dipindah pengguna lain
    function PosisiKonten($data, $order, $sidik) {
        foreach ($data['Content'] as $i => $konten) {
            if ((string)$konten['order'] === (string)$order && is_string($sidik) && hash_equals(md5($konten['htmlContent']), $sidik)) {
                return $i;
            }
        }
        PesanGagal('Isi konten sudah berubah. Muat ulang halaman dan coba kembali.');
    }

    // Membaca sasaran baris konten yang dikirim tombol opsi atau form: [id, order, sidik]
    function AmbilSasaranKonten() {
        $sasaran = is_array($_POST['sasaran'] ?? null) ? $_POST['sasaran'] : [];
        $nilai   = fn($kunci) => is_string($sasaran[$kunci] ?? null) ? $sasaran[$kunci] : '';
        return [$nilai('id'), $nilai('order'), $nilai('sidik')];
    }

    // Meneruskan sasaran baris konten melalui input tersembunyi
    function InputSasaranKonten($id, $order, $sidik) {
        foreach (['id' => $id, 'order' => $order, 'sidik' => $sidik] as $kunci => $nilai) {
            echo '<input type="hidden" name="sasaran[' . $kunci . ']" value="' . Esc($nilai) . '">';
        }
    }

    // Waktu pada JSON memakai format "Y-m-d H:i:s UTC"
    function WaktuDokumentasi() {
        return WaktuUtc() . ' UTC';
    }

    // Memotong teks panjang pada tabel
    function PotongTeks($teks, $maksimal = 30) {
        return mb_strlen($teks, 'UTF-8') > $maksimal ? mb_substr($teks, 0, $maksimal, 'UTF-8') . '...' : $teks;
    }

    // Mengambil daftar kategori yang sudah dipakai
    function KategoriDokumentasi() {
        $kategori = array_unique(array_column(BacaDokumentasi(), 'Kategori'));
        natcasesort($kategori);
        return array_values($kategori);
    }

    // Menyaring HTML dari editor: hanya tag pada daftar ini yang dipertahankan, gambar dan media dibuang
    function BersihkanHtml($html) {
        if (trim($html) === '') {
            return '';
        }
        $dokumen = new DOMDocument();
        $dokumen->loadHTML('<?xml encoding="UTF-8"><html><body>' . $html . '</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $body = $dokumen->getElementsByTagName('body')->item(0);
        return $body === null ? '' : trim(SusunHtmlAman($body));
    }

    // Menyusun ulang HTML dari node yang diizinkan, seluruh atribut dibuang kecuali alamat tautan
    function SusunHtmlAman($induk) {
        $diizinkan = ['p', 'br', 'h1', 'h2', 'h3', 'b', 'strong', 'i', 'em', 'u', 's', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'a'];
        $dibuang   = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'textarea', 'select', 'title', 'head', 'audio', 'video'];
        $hasil     = '';
        foreach ($induk->childNodes as $node) {
            if ($node instanceof DOMText) {
                $hasil .= Esc($node->nodeValue);
                continue;
            }
            $tag = strtolower($node->nodeName);
            if (!$node instanceof DOMElement || in_array($tag, $dibuang, true)) {
                continue;
            }
            if ($tag === 'br') {
                $hasil .= '<br>';
                continue;
            }
            $isi = SusunHtmlAman($node);
            if (!in_array($tag, $diizinkan, true)) {
                // Tag lain dilepas, teks di dalamnya tetap disimpan
                $hasil .= $isi;
            } elseif ($tag === 'a') {
                // Tautan hanya menuju web, email, telepon, atau halaman aplikasi ini
                $alamat = trim($node->getAttribute('href'));
                $aman   = preg_match('~^(https?://|mailto:|tel:|index\.php(\?|$))~i', $alamat) === 1;
                $hasil .= $aman ? '<a href="' . Esc($alamat) . '" target="_blank" rel="noopener noreferrer">' . $isi . '</a>' : $isi;
            } else {
                $hasil .= '<' . $tag . '>' . $isi . '</' . $tag . '>';
            }
        }
        return $hasil;
    }

    // Mengambil isi konten dari editor, menyaringnya, dan memastikan ada teks yang terbaca
    function AmbilIsiKonten() {
        $html = is_string($_POST['htmlContent'] ?? null) ? $_POST['htmlContent'] : '';
        if (strlen($html) > 500000) {
            PesanGagal('Isi konten terlalu panjang. Bagi menjadi beberapa baris konten.');
        }
        if (!mb_check_encoding($html, 'UTF-8')) {
            PesanGagal('Isi konten memuat karakter yang tidak valid.');
        }
        $html = BersihkanHtml($html);
        $teks = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_replace('/[\s\x{00A0}\x{200B}\x{FEFF}]+/u', '', $teks) === '') {
            PesanGagal('Isi konten tidak boleh kosong.');
        }
        return $html;
    }
?>
