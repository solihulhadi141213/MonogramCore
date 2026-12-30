<?php
    // Validasi izin lalu tampilkan rekap aktivitas akun per kategori
    $KodeIzin = 'Daftar Akses Pengguna';
    include "_ValidasiRequest.php";
    $DataAkses = AmbilDataWajib($Conn, 'akses', 'id_akses', 'Data akun');
    $stmt = $Conn->prepare("SELECT kategori_log, COUNT(*) AS jumlah, MAX(datetime_log) AS terakhir FROM log WHERE id_akses = ? GROUP BY kategori_log ORDER BY terakhir DESC");
    $stmt->bind_param("i", $DataAkses['id_akses']);
    $stmt->execute();
    $DaftarLog = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    BarisDetail('Nama Lengkap', Esc($DataAkses['nama_akses']));
    BarisDetail('Level Akses', Esc($DataAkses['akses']));
?>
<div class="table-responsive mt-3">
    <table class="table table-hover mb-0">
        <thead>
            <tr>
                <td align="center"><b>No</b></td>
                <td align="left"><b>Kategori Log</b></td>
                <td align="left"><b>Jumlah</b></td>
                <td align="left"><b>Terakhir</b></td>
            </tr>
        </thead>
        <tbody>
            <?php
                if (empty($DaftarLog)) {
                    echo '<tr><td colspan="4" class="text-center"><span class="text-danger">Akun ini belum memiliki aktivitas</span></td></tr>';
                }
                foreach ($DaftarLog as $i => $data) {
                    echo '
                        <tr>
                            <td align="center">' . ($i + 1) . '</td>
                            <td align="left">' . Esc($data['kategori_log']) . '</td>
                            <td align="left">' . $data['jumlah'] . '</td>
                            <td align="left"><small>' . Esc(UtcKeLokal($data['terakhir'], 'd/m/Y H:i T')) . '</small></td>
                        </tr>
                    ';
                }
            ?>
        </tbody>
    </table>
</div>
