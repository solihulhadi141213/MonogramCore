<?php
    // Pencarian bantuan pada navbar (Select2); cukup login, tanpa izin khusus
    $KodeIzin = null;
    include "../Akses/_ValidasiRequest.php";
    include "../Dokumentasi/_FungsiDokumentasi.php";
    header('Content-Type: application/json; charset=utf-8');

    // Pisahkan kata kunci menjadi kata; semua kata harus ditemukan
    $q     = is_string($_POST['q'] ?? null) ? mb_substr(trim($_POST['q']), 0, 100, 'UTF-8') : '';
    $kata  = mb_strlen($q, 'UTF-8') < 2 ? [] : array_unique(preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY));
    $batas = 10;
    $page  = max(1, (int)($_POST['page'] ?? 1));
    $hasil = [];
    foreach ($kata ? BacaDokumentasi() : [] as $data) {
        // Isi konten dicari dari teksnya saja; antarblok diberi spasi agar kata tidak menyatu
        $html   = implode(' ', array_column($data['Content'], 'htmlContent'));
        $isi    = html_entity_decode(strip_tags(preg_replace('~<(?=/?(p|br|li|ul|ol|h[1-3]|pre|blockquote)\b)~i', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $bagian = [$data['Judul'], $data['Kategori'], $data['Deskripsi'], $isi];

        // Nilai makin kecil jika kata ditemukan pada bagian yang lebih utama
        $nilai = 0;
        foreach ($kata as $satu) {
            $posisi = null;
            foreach ($bagian as $i => $teks) {
                if (mb_stripos($teks, $satu, 0, 'UTF-8') !== false) {
                    $posisi = $i;
                    break;
                }
            }
            if ($posisi === null) {
                continue 2;
            }
            $nilai += $posisi;
        }
        $hasil[] = ['nilai' => $nilai, 'id' => $data['id'], 'text' => $data['Judul'], 'deskripsi' => PotongTeks($data['Deskripsi'], 80)];
    }
    usort($hasil, fn($a, $b) => $a['nilai'] <=> $b['nilai'] ?: strnatcasecmp($a['text'], $b['text']));

    // Kirim satu halaman hasil sesuai format Select2
    echo json_encode([
        'results'    => array_slice($hasil, ($page - 1) * $batas, $batas),
        'pagination' => ['more' => count($hasil) > $page * $batas]
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
?>
