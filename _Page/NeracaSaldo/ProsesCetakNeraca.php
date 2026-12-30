<?php
    require '../../vendor/autoload.php';

    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";
    include "../../_Config/Session.php";

    if (empty($SessionIdAkses)) {
        echo '<div class="alert alert-danger text-center" role="alert"><b>Maaf!!</b><br>Sesi Akses Sudah Berakhir, Silakan Login Ulang</div>';
        exit;
    }

    $periode1 = $_GET['periode1'] ?? '';
    $periode2 = $_GET['periode2'] ?? '';

    if ($periode1 === '' || $periode2 === '') {
        echo '<div class="alert alert-danger text-center" role="alert"><b>Maaf!!</b><br>Periode Awal dan Akhir Laporan Tidak Boleh Kosong!</div>';
        exit;
    }

    $jml_data = 0;
    $stmtCount = $Conn->prepare("SELECT COUNT(*) AS total FROM akun_perkiraan");
    if ($stmtCount !== false && $stmtCount->execute()) {
        $jml_data = (int)($stmtCount->get_result()->fetch_assoc()['total'] ?? 0);
        $stmtCount->close();
    }

    if ($jml_data === 0) {
        echo '<div class="alert alert-danger text-center" role="alert"><b>Maaf!!</b><br>Tidak ada akun perkiraan yang terdaftar pada database!</div>';
        exit;
    }

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    $sheet->setCellValue('A1', 'No');
    $sheet->setCellValue('B1', 'Kode');
    $sheet->setCellValue('C1', 'Nama Akun');
    $sheet->setCellValue('D1', 'Saldo Normal');
    $sheet->setCellValue('E1', 'Debet');
    $sheet->setCellValue('F1', 'Kredit');
    $sheet->setCellValue('G1', 'Saldo');

    $stmtUtama = $Conn->prepare("SELECT kode, nama, saldo_normal FROM akun_perkiraan WHERE level = '1' ORDER BY nama");
    $stmtAnak  = $Conn->prepare("SELECT kode, nama, saldo_normal FROM akun_perkiraan WHERE kode LIKE ? AND level != '1' ORDER BY nama");
    $stmtJurnal = $Conn->prepare("SELECT 
        COALESCE(SUM(CASE WHEN d_k = 'D' THEN nilai ELSE 0 END), 0) AS debet,
        COALESCE(SUM(CASE WHEN d_k = 'K' THEN nilai ELSE 0 END), 0) AS kredit
        FROM jurnal WHERE kode_perkiraan = ? AND tanggal >= ? AND tanggal <= ?");

    $rowNumber = 2;
    $NoUtama = 1;

    $stmtUtama->execute();
    $resUtama = $stmtUtama->get_result();

    while ($GroupUtama = $resUtama->fetch_assoc()) {
        $kode_utama = $GroupUtama['kode'];
        $sheet->setCellValue('A' . $rowNumber, $NoUtama);
        $sheet->setCellValue('B' . $rowNumber, $kode_utama);
        $sheet->setCellValue('C' . $rowNumber, $GroupUtama['nama']);
        $sheet->setCellValue('D' . $rowNumber, $GroupUtama['saldo_normal']);

        $rowNumber++;
        $NoAnak = 1;

        $kodePattern = $kode_utama . '%';
        $stmtAnak->bind_param("s", $kodePattern);
        $stmtAnak->execute();
        $resAnak = $stmtAnak->get_result();

        while ($AnakGroup = $resAnak->fetch_assoc()) {
            $kode_anak = $AnakGroup['kode'];
            $saldo_normal_anak = $AnakGroup['saldo_normal'];

            $stmtJurnal->bind_param("sss", $kode_anak, $periode1, $periode2);
            $stmtJurnal->execute();
            $rowJurnal = $stmtJurnal->get_result()->fetch_assoc();

            $JumlahDebet  = (float)($rowJurnal['debet'] ?? 0);
            $JumlahKredit = (float)($rowJurnal['kredit'] ?? 0);
            $JumlahSaldo  = ($saldo_normal_anak === "Debet") ? ($JumlahDebet - $JumlahKredit) : ($JumlahKredit - $JumlahDebet);

            $sheet->setCellValue('A' . $rowNumber, $NoAnak);
            $sheet->setCellValue('B' . $rowNumber, $kode_anak);
            $sheet->setCellValue('C' . $rowNumber, $AnakGroup['nama']);
            $sheet->setCellValue('D' . $rowNumber, $saldo_normal_anak);
            $sheet->setCellValue('E' . $rowNumber, "Rp " . number_format($JumlahDebet, 0, ',', '.'));
            $sheet->setCellValue('F' . $rowNumber, "Rp " . number_format($JumlahKredit, 0, ',', '.'));
            $sheet->setCellValue('G' . $rowNumber, "Rp " . number_format($JumlahSaldo, 0, ',', '.'));

            $rowNumber++;
            $NoAnak++;
        }

        $NoUtama++;
    }

    $stmtUtama->close();
    $stmtAnak->close();
    $stmtJurnal->close();

    $filename = 'Neraca_Saldo_' . date('Ymd') . '.xlsx';
    $writer = new Xlsx($spreadsheet);
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    $writer->save('php://output');
    exit;
?>
