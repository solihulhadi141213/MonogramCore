<?php
    use PhpOffice\PhpSpreadsheet\IOFactory;

    // Validasi sesi, izin, dan token CSRF sebelum membaca file
    $KodeIzin  = 'Import Supplier';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiSupplier.php";
    require "../../vendor/autoload.php";
    $BatasBaris = 5000;

    // Validasi file yang diunggah
    $file = $_FILES['file_supplier'] ?? null;
    if (!is_array($file) || is_array($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        PesanGagal('Pilih file Excel yang akan diimpor.');
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > 5 * 1024 * 1024) {
        PesanGagal('Ukuran file maksimal 5 MB.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        PesanGagal('File gagal diunggah. Silakan coba kembali.');
    }
    if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'xlsx') {
        PesanGagal('File harus berformat .xlsx.');
    }

    // Baca workbook; jumlah baris diperiksa sebelum seluruh isi dimuat
    try {
        $reader = IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(true);
        $info = $reader->listWorksheetInfo($file['tmp_name']);
        $terlaluBanyak = max(array_column($info, 'totalRows')) > $BatasBaris + 1;
        if (!$terlaluBanyak) {
            $workbook = $reader->load($file['tmp_name']);
            $sheet    = $workbook->getSheetByName('Data Supplier') ?? $workbook->getActiveSheet();
        }
    } catch (Throwable $e) {
        PesanGagal('File tidak dapat dibaca. Gunakan template import yang disediakan.');
    }
    if ($terlaluBanyak) {
        PesanGagal('Data maksimal ' . $BatasBaris . ' baris dalam satu file.');
    }

    // Mengubah isi sel menjadi teks; angka panjang tidak ditulis dalam notasi ilmiah
    function TeksSel($sheet, $alamat) {
        $nilai = $sheet->getCell($alamat)->getValue();
        return trim(is_float($nilai) ? sprintf('%.0f', $nilai) : (string)$nilai);
    }

    // Pastikan judul kolom sama dengan template
    $kolom = array_keys(KOLOM_SUPPLIER);
    foreach ($kolom as $i => $nama) {
        if (strcasecmp(TeksSel($sheet, chr(65 + $i) . '1'), KOLOM_SUPPLIER[$nama][0]) !== 0) {
            PesanGagal('Judul kolom tidak sesuai. Unduh template terbaru dan jangan mengubah nama atau urutan kolom.');
        }
    }

    // Simpan baris yang valid dalam satu transaksi; baris bermasalah dilewati dan dicatat
    $JumlahSimpan = 0;
    $Catatan      = [];
    $Conn->begin_transaction();
    try {
        for ($baris = 2; $baris <= $sheet->getHighestDataRow(); $baris++) {
            $input = [];
            foreach ($kolom as $i => $nama) {
                $input[$nama] = TeksSel($sheet, chr(65 + $i) . $baris);
            }
            if (implode('', $input) === '') {
                continue;
            }
            [$data, $error] = PeriksaSupplier($input);
            // Baris kembar di dalam file ikut terdeteksi karena baris sebelumnya sudah tersimpan
            if (empty($error) && SupplierSudahAda($Conn, $data)) {
                $error[] = 'Supplier dengan nama, kontak, dan email tersebut sudah terdaftar';
            }
            if (!empty($error)) {
                $Catatan[$baris] = implode('; ', $error);
                continue;
            }
            SimpanSupplier($Conn, $data);
            $JumlahSimpan++;
        }
        $Conn->commit();
    } catch (Throwable $e) {
        $Conn->rollback();
        PesanErrorServer('Import supplier', $e);
    }

    // Tampilkan hasil import beserta baris yang perlu diperbaiki
    if ($JumlahSimpan > 0) {
        addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Supplier', 'Import Supplier');
        echo '<div class="alert alert-success" role="alert"><small>' . $JumlahSimpan . ' supplier berhasil diimpor.</small></div>';
    } else {
        echo '<div class="alert alert-danger" role="alert"><small>Tidak ada supplier yang diimpor.</small></div>';
    }
    if (!empty($Catatan)) {
        echo '<div class="alert alert-warning mb-0"><small><b>' . count($Catatan) . ' baris dilewati:</b></small><ul class="mb-0 mt-2 ps-3">';
        foreach (array_slice($Catatan, 0, 100, true) as $nomor => $pesan) {
            echo '<li><small>Baris ' . $nomor . ': ' . Esc($pesan) . '</small></li>';
        }
        echo count($Catatan) > 100 ? '<li><small>dan ' . (count($Catatan) - 100) . ' baris lainnya</small></li>' : '';
        echo '</ul></div>';
    }
?>
