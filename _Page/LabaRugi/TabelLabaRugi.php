<?php
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";

    date_default_timezone_set('Asia/Jakarta');

    if (empty($SessionIdAkses)) {
        echo '<div class="row mb-3"><div class="col-md-12 text-center"><code>Sesi Akses Sudah Berakhir. Silakan Login Ulang!</code></div></div>';
        exit;
    }

    $periode1         = $_POST['periode1'] ?? '';
    $periode2         = $_POST['periode2'] ?? '';
    $akun_pemasukan   = $_POST['akun_pemasukan'] ?? '';
    $akun_pengeluaran = $_POST['akun_pengeluaran'] ?? '';

    if ($periode1 === '' || $periode2 === '' || $akun_pemasukan === '' || $akun_pengeluaran === '') {
        echo '<div class="card-body"><div class="alert alert-danger text-center" role="alert">Periode dan Akun Laba-Rugi tidak boleh kosong.</div></div>';
        exit;
    }

    $stmtAkun = $Conn->prepare("SELECT kode, saldo_normal FROM akun_perkiraan WHERE kd1 = ? ORDER BY kode ASC");
    $stmtJurnal = $Conn->prepare("SELECT tanggal, kategori, nama_perkiraan, d_k, nilai FROM jurnal WHERE kode_perkiraan = ? AND tanggal >= ? AND tanggal <= ? ORDER BY id_jurnal DESC");

    if ($stmtAkun === false || $stmtJurnal === false) {
        echo '<div class="card-body"><div class="alert alert-danger text-center" role="alert">Gagal menyiapkan query laporan laba-rugi.</div></div>';
        exit;
    }

    $renderBarisLabaRugi = function ($kodeKd1, $prefix) use ($stmtAkun, $stmtJurnal, $periode1, $periode2) {
        $no = 1;
        $saldo = 0.0;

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
                    $debetKreditLabel = '<span class="text-success">' . $debetKreditReal . '</span>';
                } else {
                    $saldo -= $nilai;
                    $debetKreditLabel = '<span class="text-danger">(' . $debetKreditReal . ')</span>';
                }

                echo '<tr>';
                echo '  <td class="text-center">' . $prefix . '.' . $no . '</td>';
                echo '  <td class="text-left">' . htmlspecialchars($jurnal['tanggal'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
                echo '  <td class="text-left">' . htmlspecialchars($jurnal['kategori'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
                echo '  <td class="text-left">' . htmlspecialchars($kodeAkun . ' ' . ($jurnal['nama_perkiraan'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
                echo '  <td class="text-left">' . $debetKreditLabel . '</td>';
                echo '  <td align="right">Rp ' . number_format($nilai, 0, ',', '.') . '</td>';
                echo '  <td align="right">Rp ' . number_format($saldo, 0, ',', '.') . '</td>';
                echo '</tr>';
                $no++;
            }
        }

        return $saldo;
    };
?>
<div class="card-body">
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="table table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th class="text-center"><b>No</b></th>
                            <th class="text-center"><b>Tanggal</b></th>
                            <th class="text-center"><b>Kategori</b></th>
                            <th class="text-center"><b>Akun Perkiraan</b></th>
                            <th class="text-center"><b>Debet/Kredit</b></th>
                            <th class="text-center"><b>Nominal</b></th>
                            <th class="text-center"><b>Saldo</b></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="bg-info">
                            <td><b>A.</b></td>
                            <td colspan="6"><b>Transaksi Pemasukan</b></td>
                        </tr>
                        <?php $SaldoPemasukan = $renderBarisLabaRugi($akun_pemasukan, 'A'); ?>
                        <tr>
                            <td></td>
                            <td colspan="5"><b>JUMLAH SALDO PEMASUKAN</b></td>
                            <td align="right"><b>Rp <?php echo number_format($SaldoPemasukan, 0, ',', '.'); ?></b></td>
                        </tr>
                        <tr class="bg-info">
                            <td><b>B.</b></td>
                            <td colspan="6"><b>Transaksi Pengeluaran</b></td>
                        </tr>
                        <?php $SaldoPengeluaran = $renderBarisLabaRugi($akun_pengeluaran, 'B'); ?>
                        <tr>
                            <td></td>
                            <td colspan="5"><b>JUMLAH SALDO PENGELUARAN</b></td>
                            <td align="right"><b>Rp <?php echo number_format($SaldoPengeluaran, 0, ',', '.'); ?></b></td>
                        </tr>
                        <?php
                            $LabaRugi = $SaldoPemasukan - $SaldoPengeluaran;
                            $LabaRugiFormat = "Rp " . number_format($LabaRugi, 0, ',', '.');
                            $LabelLabaRugi = ($LabaRugi < 0)
                                ? '<span class="text-danger">' . $LabaRugiFormat . '</span>'
                                : '<span class="text-success">' . $LabaRugiFormat . '</span>';
                        ?>
                        <tr>
                            <td></td>
                            <td colspan="5"><b>ESTIMASI LABA/RUGI</b></td>
                            <td align="right"><b><?php echo $LabelLabaRugi; ?></b></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12 mb-4 text-center">
            <a href="_Page/LabaRugi/CetakLabaRugi.php?periode1=<?php echo urlencode($periode1); ?>&periode2=<?php echo urlencode($periode2); ?>&akun_pemasukan=<?php echo urlencode($akun_pemasukan); ?>&akun_pengeluaran=<?php echo urlencode($akun_pengeluaran); ?>" target="_blank" class="btn btn-md btn-outline-dark btn-rounded">
                <i class="bi bi-printer"></i> Export Laporan
            </a>
        </div>
    </div>
</div>
<?php
    $stmtAkun->close();
    $stmtJurnal->close();
?>
