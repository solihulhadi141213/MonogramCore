<?php
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";
    include "../../_Config/Session.php";

    if (empty($SessionIdAkses)) {
        echo '<div class="alert alert-danger text-center" role="alert"><b>Maaf!!</b><br>Sesi Akses Sudah Berakhir, Silakan Login Ulang</div>';
        exit;
    }

    $periode1 = $_POST['periode1'] ?? '';
    $periode2 = $_POST['periode2'] ?? '';

    if ($periode1 === '') {
        echo '<div class="alert alert-danger text-center" role="alert"><b>Maaf!!</b><br>Periode Awal Laporan Tidak Boleh Kosong!</div>';
        exit;
    }
    if ($periode2 === '') {
        echo '<div class="alert alert-danger text-center" role="alert"><b>Maaf!!</b><br>Periode Akhir Laporan Tidak Boleh Kosong!</div>';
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

    $tanggal1 = date('d/m/y', strtotime($periode1));
    $tanggal2 = date('d/m/y', strtotime($periode2));

    $stmtUtama = $Conn->prepare("SELECT id_perkiraan, kode, nama, saldo_normal FROM akun_perkiraan WHERE level = '1' ORDER BY nama");
    $stmtAnak  = $Conn->prepare("SELECT id_perkiraan, kode, nama, saldo_normal, level FROM akun_perkiraan WHERE kode LIKE ? AND level != '1' ORDER BY nama");
    $stmtJurnal = $Conn->prepare("SELECT 
        COALESCE(SUM(CASE WHEN d_k = 'D' THEN nilai ELSE 0 END), 0) AS debet,
        COALESCE(SUM(CASE WHEN d_k = 'K' THEN nilai ELSE 0 END), 0) AS kredit
        FROM jurnal WHERE kode_perkiraan = ? AND tanggal >= ? AND tanggal <= ?");

    if ($stmtUtama === false || $stmtAnak === false || $stmtJurnal === false) {
        echo '<div class="alert alert-danger text-center" role="alert">Gagal menyiapkan query neraca saldo.</div>';
        exit;
    }
?>
<div class="row mb-4">
    <div class="col-md-12 text-center">
        <b>LAPORAN NERACA SALDO</b><br>
        <span>Periode <?php echo htmlspecialchars($tanggal1 . ' s/d ' . $tanggal2, ENT_QUOTES, 'UTF-8'); ?></span><br>
    </div>
</div>
<div class="row mb-4">
    <div class="col-md-12 text-center">
        <a href="_Page/NeracaSaldo/ProsesCetakNeraca.php?periode1=<?php echo urlencode($periode1); ?>&periode2=<?php echo urlencode($periode2); ?>" target="_blank" class="btn btn-sm btn-outline-grayish btn-rounded">
            <i class="bi bi-printer"></i> Cetak Neraca Saldo
        </a>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12 table table-responsive">
        <table class="table table-hover table-bordered">
            <thead>
                <tr>
                    <td align="center"><b>No</b></td>
                    <td align="center"><b>Kode</b></td>
                    <td align="center"><b>Nama Akun</b></td>
                    <td align="center"><b>Saldo Normal</b></td>
                    <td align="center"><b>Debet</b></td>
                    <td align="center"><b>Kredit</b></td>
                    <td align="center"><b>Saldo</b></td>
                </tr>
            </thead>
            <tbody>
                <?php
                    $NoUtama = 1;
                    $stmtUtama->execute();
                    $resUtama = $stmtUtama->get_result();

                    while ($GroupUtama = $resUtama->fetch_assoc()) {
                        $kode_utama = $GroupUtama['kode'];
                        $nama_utama = $GroupUtama['nama'];

                        echo '<tr>';
                        echo '  <td align="center"><b>' . $NoUtama . '</b></td>';
                        echo '  <td align="left"><b>' . htmlspecialchars($kode_utama, ENT_QUOTES, 'UTF-8') . '</b></td>';
                        echo '  <td align="left"><b>' . htmlspecialchars($nama_utama, ENT_QUOTES, 'UTF-8') . '</b></td>';
                        echo '  <td align="left"></td>';
                        echo '  <td align="right"></td>';
                        echo '  <td align="right"></td>';
                        echo '  <td align="right"></td>';
                        echo '</tr>';

                        $NoAnak = 1;
                        $kodePattern = $kode_utama . '%';
                        $stmtAnak->bind_param("s", $kodePattern);
                        $stmtAnak->execute();
                        $resAnak = $stmtAnak->get_result();

                        while ($AnakGroup = $resAnak->fetch_assoc()) {
                            $nama_anak = $AnakGroup['nama'];
                            $saldo_normal_anak = $AnakGroup['saldo_normal'];
                            $kode = $AnakGroup['kode'];
                            $levelInt = (int)$AnakGroup['level'];

                            $LevelTerbawah = 0;
                            if ($levelInt >= 1 && $levelInt <= 5) {
                                $colKd = 'kd' . $levelInt;
                                $stmtLeaf = $Conn->prepare("SELECT COUNT(*) AS total FROM akun_perkiraan WHERE `{$colKd}` = ?");
                                if ($stmtLeaf !== false) {
                                    $stmtLeaf->bind_param("s", $kode);
                                    $stmtLeaf->execute();
                                    $LevelTerbawah = (int)($stmtLeaf->get_result()->fetch_assoc()['total'] ?? 0);
                                    $stmtLeaf->close();
                                }
                            }

                            if ($LevelTerbawah === 1) {
                                $stmtJurnal->bind_param("sss", $kode, $periode1, $periode2);
                                $stmtJurnal->execute();
                                $rowJurnal = $stmtJurnal->get_result()->fetch_assoc();

                                $JumlahDebet  = (float)($rowJurnal['debet'] ?? 0);
                                $JumlahKredit = (float)($rowJurnal['kredit'] ?? 0);
                                $JumlahSaldo  = ($saldo_normal_anak === "Debet") ? ($JumlahDebet - $JumlahKredit) : ($JumlahKredit - $JumlahDebet);

                                echo '<tr class="text text-grayish">';
                                echo '  <td align="center">' . $NoAnak . '</td>';
                                echo '  <td align="left">' . htmlspecialchars($kode, ENT_QUOTES, 'UTF-8') . '</td>';
                                echo '  <td align="left">' . htmlspecialchars($nama_anak, ENT_QUOTES, 'UTF-8') . '</td>';
                                echo '  <td align="left">' . htmlspecialchars($saldo_normal_anak, ENT_QUOTES, 'UTF-8') . '</td>';
                                echo '  <td align="right">' . number_format($JumlahDebet, 0, ',', '.') . '</td>';
                                echo '  <td align="right">' . number_format($JumlahKredit, 0, ',', '.') . '</td>';
                                echo '  <td align="right">' . number_format($JumlahSaldo, 0, ',', '.') . '</td>';
                                echo '</tr>';
                                $NoAnak++;
                            }
                        }
                        $NoUtama++;
                    }
                    $stmtUtama->close();
                    $stmtAnak->close();
                    $stmtJurnal->close();
                ?>
            </tbody>
        </table>
    </div>
</div>
