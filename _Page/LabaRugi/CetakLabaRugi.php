<?php
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    require '../../vendor/autoload.php';

    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

    date_default_timezone_set('Asia/Jakarta');

    if (empty($SessionIdAkses)) {
        die('Sesi Akses Sudah Berakhir. Silakan Login Ulang!');
    }

    $periode1         = $_GET['periode1'] ?? null;
    $periode2         = $_GET['periode2'] ?? null;
    $akun_pemasukan   = $_GET['akun_pemasukan'] ?? null;
    $akun_pengeluaran = $_GET['akun_pengeluaran'] ?? null;

    if (!$periode1 || !$periode2 || !$akun_pemasukan || !$akun_pengeluaran) {
        die('Periode dan Akun Tidak Boleh Kosong');
    }

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setCellValue('A1', 'No');
    $sheet->setCellValue('B1', 'Tanggal');
    $sheet->setCellValue('C1', 'Kategori');
    $sheet->setCellValue('D1', 'Akun Perkiraan');
    $sheet->setCellValue('E1', 'Debet/Kredit');
    $sheet->setCellValue('F1', 'Nominal');
    $sheet->setCellValue('G1', 'Saldo');

    $stmtAkun = $Conn->prepare("SELECT kode, saldo_normal FROM akun_perkiraan WHERE kd1 = ? ORDER BY kode ASC");
    $stmtJurnal = $Conn->prepare("SELECT tanggal, kategori, nama_perkiraan, d_k, nilai FROM jurnal WHERE kode_perkiraan = ? AND tanggal >= ? AND tanggal <= ? ORDER BY id_jurnal DESC");

    if ($stmtAkun === false || $stmtJurnal === false) {
        die('Gagal menyiapkan query laporan laba rugi.');
    }

    $isiBagianLabaRugi = function ($kodeKd1, $prefix, &$row, &$saldo) use ($sheet, $stmtAkun, $stmtJurnal, $periode1, $periode2) {
        $no = 1;
        $stmtAkun->bind_param("s", $kodeKd1);
        $stmtAkun->execute();
        $resAkun = $stmtAkun->get_result();

        while ($dataAkun = $resAkun->fetch_assoc()) {
            $kodeAkun = $dataAkun['kode'];
            $saldoNormal = $dataAkun['saldo_normal'];

            $stmtJurnal->bind_param("sss", $kodeAkun, $periode1, $periode2);
            $stmtJurnal->execute();
            $resJurnal = $stmtJurnal->get_result();

            while ($jurnal = $resJurnal->fetch_assoc()) {
                $nilai = (float)($jurnal['nilai'] ?? 0);
                $debetKreditReal = ($jurnal['d_k'] === "D") ? 'Debet' : 'Kredit';

                if ($debetKreditReal === $saldoNormal) {
                    $saldo += $nilai;
                } else {
                    $saldo -= $nilai;
                }

                $sheet->setCellValue('A' . $row, $prefix . '.' . $no);
                $sheet->setCellValue('B' . $row, $jurnal['tanggal']);
                $sheet->setCellValue('C' . $row, $jurnal['kategori']);
                $sheet->setCellValue('D' . $row, $kodeAkun . ' ' . $jurnal['nama_perkiraan']);
                $sheet->setCellValue('E' . $row, $debetKreditReal);
                $sheet->setCellValue('F' . $row, $nilai);
                $sheet->setCellValue('G' . $row, $saldo);

                $row++;
                $no++;
            }
        }
    };

    // Data pemasukan
    $row = 2;
    $saldoPemasukan = 0.0;
    $sheet->setCellValue('A' . $row, 'A');
    $sheet->setCellValue('B' . $row, 'Transaksi Pemasukan');
    $row++;
    $isiBagianLabaRugi($akun_pemasukan, 'A', $row, $saldoPemasukan);

    // Data pengeluaran
    $saldoPengeluaran = 0.0;
    $sheet->setCellValue('A' . $row, 'B');
    $sheet->setCellValue('B' . $row, 'Transaksi Pengeluaran');
    $row++;
    $isiBagianLabaRugi($akun_pengeluaran, 'B', $row, $saldoPengeluaran);

    $stmtAkun->close();
    $stmtJurnal->close();

    // Estimasi Laba/Rugi
    $labaRugi = $saldoPemasukan - $saldoPengeluaran;
    $sheet->setCellValue('A' . $row, '');
    $sheet->setCellValue('B' . $row, 'Estimasi Laba/Rugi');
    $sheet->setCellValue('G' . $row, $labaRugi);

    $writer = new Xlsx($spreadsheet);
    $filename = 'Laporan_Laba_Rugi_' . date('Y-m-d') . '.xlsx';

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer->save('php://output');
?>
