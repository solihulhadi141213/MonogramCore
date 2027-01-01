<?php
    // Berkas pendukung: fungsi bersama untuk membaca dan mengirim file Excel pada fitur import dan export.
    // Dimuat setelah ../Akses/_ValidasiRequest.php karena memakai Esc() dan PesanGagal().
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

    if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
        http_response_code(404);
        exit;
    }
    require_once __DIR__ . "/../../vendor/autoload.php";

    // Batas file import
    const BATAS_BARIS_IMPORT = 5000;

    // Memeriksa file kiriman lalu mengembalikan sheet yang akan dibaca
    function BukaFileImport($namaInput, $namaSheet) {
        $file = $_FILES[$namaInput] ?? null;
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

        // Jumlah baris diperiksa sebelum seluruh isi dimuat
        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $terlaluBanyak = max(array_column($reader->listWorksheetInfo($file['tmp_name']), 'totalRows')) > BATAS_BARIS_IMPORT + 1;
            if (!$terlaluBanyak) {
                $workbook = $reader->load($file['tmp_name']);
                $sheet    = $workbook->getSheetByName($namaSheet) ?? $workbook->getActiveSheet();
            }
        } catch (Throwable $e) {
            PesanGagal('File tidak dapat dibaca. Gunakan template import yang disediakan.');
        }
        if ($terlaluBanyak) {
            PesanGagal('Data maksimal ' . number_format(BATAS_BARIS_IMPORT, 0, ',', '.') . ' baris dalam satu file.');
        }
        return $sheet;
    }

    // Mengambil isi sel apa adanya; sel rumus memakai hasil terakhir yang disimpan Excel
    function NilaiSel($sheet, $kolom, $baris) {
        $sel = $sheet->getCell([$kolom, $baris]);
        return $sel->isFormula() ? $sel->getOldCalculatedValue() : $sel->getValue();
    }

    // Mengubah isi sel menjadi teks; angka panjang tidak ditulis dalam notasi ilmiah
    function TeksSel($nilai) {
        if (is_float($nilai) && floor($nilai) === $nilai) {
            return sprintf('%.0f', $nilai);
        }
        return trim(str_replace("\r\n", "\n", (string)$nilai));
    }

    // Membaca nominal rupiah dari sel; sel angka harus bulat agar 75.125 tidak terbaca sebagai 75125
    function RupiahSel($nilai) {
        if (is_float($nilai) && floor($nilai) !== $nilai) {
            return null;
        }
        return BacaRupiah(TeksSel($nilai));
    }

    // Membaca angka desimal dari sel; teks boleh memakai koma, contoh: 1,5
    function DesimalSel($nilai) {
        return BacaDesimal(str_replace(',', '.', TeksSel($nilai)));
    }

    // Membaca tanggal dari sel menjadi Y-m-d; sel tanggal Excel berupa angka, sedangkan teks memakai DD/MM/YYYY atau YYYY-MM-DD
    function TanggalSel($nilai) {
        if (is_int($nilai) || is_float($nilai)) {
            return $nilai >= 1 && $nilai < 2958466 ? BacaTanggal(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($nilai)->format('Y-m-d')) : null;
        }
        $teks = TeksSel($nilai);
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/D', $teks, $bagian)) {
            $teks = sprintf('%s-%02d-%02d', $bagian[3], $bagian[2], $bagian[1]);
        }
        return BacaTanggal($teks);
    }

    // Menampilkan hasil import beserta baris yang dilewati; $catatan berisi [nomor baris => alasan]
    function TampilHasilImport($jumlah, $label, $catatan) {
        if ($jumlah > 0) {
            echo '<div class="alert alert-success" role="alert"><small>' . $jumlah . ' ' . $label . ' berhasil diimpor.</small></div>';
        } else {
            echo '<div class="alert alert-danger" role="alert"><small>Tidak ada ' . $label . ' yang diimpor.</small></div>';
        }
        if (!empty($catatan)) {
            echo '<div class="alert alert-warning mb-0"><small><b>' . count($catatan) . ' baris dilewati:</b></small><ul class="mb-0 mt-2 ps-3">';
            foreach (array_slice($catatan, 0, 100, true) as $nomor => $pesan) {
                echo '<li><small>Baris ' . $nomor . ': ' . Esc($pesan) . '</small></li>';
            }
            echo count($catatan) > 100 ? '<li><small>dan ' . (count($catatan) - 100) . ' baris lainnya</small></li>' : '';
            echo '</ul></div>';
        }
    }

    // Menulis satu sheet beserta nomor urut. $kolom berisi [nama => [judul, lebar, format]];
    // format kosong berarti teks, dan kolom tanggal berisi teks Y-m-d atau Y-m-d H:i:s yang diubah menjadi tanggal Excel.
    // $awal adalah nomor baris judul kolom, agar baris di atasnya dapat diisi judul data.
    function TulisSheet($sheet, $judul, $kolom, $daftar, $awal = 1) {
        $sheet->setTitle($judul);
        $sheet->fromArray(array_merge(['No'], array_column($kolom, 0)), null, 'A' . $awal);
        $sheet->getStyle("{$awal}:{$awal}")->getFont()->setBold(true);
        $sheet->freezePane('A' . ($awal + 1));
        $baris = $awal + 1;
        foreach ($daftar as $data) {
            $sheet->setCellValue([1, $baris], $baris - $awal);
            $nomor = 2;
            foreach ($kolom as $nama => [, , $format]) {
                $nilai = $data[$nama];
                $sel   = [$nomor++, $baris];
                if ($format === '') {
                    // Teks ditulis eksplisit agar isi sel tidak dijalankan sebagai rumus
                    $sheet->setCellValueExplicit($sel, (string)$nilai, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                } elseif ($nilai !== null && $nilai !== '') {
                    $angka = str_contains($format, 'yyyy') ? \PhpOffice\PhpSpreadsheet\Shared\Date::stringToExcel($nilai) : (float)$nilai;
                    $sheet->setCellValueExplicit($sel, $angka, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
                }
            }
            $baris++;
        }
        $nomor = 2;
        foreach ($kolom as [, $lebar, $format]) {
            if ($format !== '' && $baris > $awal + 1) {
                $sheet->getStyle([$nomor, $awal + 1, $nomor, $baris - 1])->getNumberFormat()->setFormatCode($format);
            }
            $sheet->getColumnDimensionByColumn($nomor++)->setWidth($lebar);
        }
    }

    // Menyusun file Excel di memori agar kegagalan tidak menghasilkan unduhan rusak
    function SusunExcel($spreadsheet) {
        ob_start();
        try {
            (new Xlsx($spreadsheet))->save('php://output');
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return ob_get_clean();
    }

    // Mengirim file Excel ke browser
    function KirimExcel($isiFile, $namaFile) {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Content-Length: ' . strlen($isiFile));
        header('Cache-Control: max-age=0');
        echo $isiFile;
        exit;
    }
?>
