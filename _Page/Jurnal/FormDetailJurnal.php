<?php
    //Koneksi
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";
    include "../../_Config/Session.php";
    if(empty($SessionIdAkses)){
        echo '<div class="row">';
        echo '  <div class="col-md-12 mb-3 text-center">';
        echo '      <small class="text-danger">Sesi Akses Sudah Berakhir, Silahkan Login Ulang</small>';
        echo '  </div>';
        echo '</div>';
    }else{
        if(empty($_POST['id_jurnal'])){
            echo '<div class="row">';
            echo '  <div class="col-md-12 mb-3 text-center">';
            echo '      <small class="text-danger">Tidak ada data yang ditangkap oleh sistem</small>';
            echo '  </div>';
            echo '</div>';
        }else{
            $id_jurnal = validateAndSanitizeInput($_POST['id_jurnal']);
            // Buka Detail Jurnal dalam 1 query prepared statement
            $stmtJurnal = $Conn->prepare("SELECT kategori, uuid, tanggal, kode_perkiraan, nama_perkiraan, d_k, nilai FROM jurnal WHERE id_jurnal = ? LIMIT 1");
            $dataJurnal = null;
            if ($stmtJurnal !== false) {
                $stmtJurnal->bind_param("s", $id_jurnal);
                $stmtJurnal->execute();
                $resJurnal = $stmtJurnal->get_result();
                $dataJurnal = $resJurnal->fetch_assoc();
                $stmtJurnal->close();
            }
            $kategori = htmlspecialchars($dataJurnal['kategori'] ?? '', ENT_QUOTES, 'UTF-8');
            $uuid = htmlspecialchars($dataJurnal['uuid'] ?? '', ENT_QUOTES, 'UTF-8');
            $tanggal = $dataJurnal['tanggal'] ?? '';
            $kode_perkiraan = htmlspecialchars($dataJurnal['kode_perkiraan'] ?? '', ENT_QUOTES, 'UTF-8');
            $nama_perkiraan = htmlspecialchars($dataJurnal['nama_perkiraan'] ?? '', ENT_QUOTES, 'UTF-8');
            $d_k = htmlspecialchars($dataJurnal['d_k'] ?? '', ENT_QUOTES, 'UTF-8');
            $nilai = (float)($dataJurnal['nilai'] ?? 0);
            // Format tanggal
            $TanggalFormat = !empty($tanggal) ? date('d/m/Y', strtotime($tanggal)) : '-';
            // Format Rupiah
            $nilai = "Rp " . number_format($nilai, 0, ',', '.');
?>
            <div class="row mb-3">
                <div class="col-md-6">Kode Referensi</div>
                <div class="col-md-6">
                    <code class="text text-grayish"><?php echo $uuid; ?></code>
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-6">Kategori</div>
                <div class="col-md-6">
                    <code class="text text-grayish"><?php echo $kategori; ?></code>
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-6">Tanggal</div>
                <div class="col-md-6">
                    <code class="text text-grayish"><?php echo $TanggalFormat; ?></code>
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-6">Kode Akun</div>
                <div class="col-md-6">
                    <code class="text text-grayish"><?php echo $kode_perkiraan; ?></code>
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-6">Nama Akun</div>
                <div class="col-md-6">
                    <code class="text text-grayish"><?php echo $nama_perkiraan; ?></code>
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-6">Debet/Kredit</div>
                <div class="col-md-6">
                    <code class="text text-grayish"><?php echo $d_k; ?></code>
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-6">Nilai (Rp)</div>
                <div class="col-md-6">
                    <code class="text text-grayish"><?php echo $nilai; ?></code>
                </div>
            </div>
<?php
        }
    }
?>