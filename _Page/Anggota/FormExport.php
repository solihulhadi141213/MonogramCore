<?php
    // Muat koneksi dan validasi sesi serta izin sebelum menampilkan ringkasan ekspor.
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
    }elseif (IjinAksesSaya($Conn, $SessionIdAkses, 'Export Member') !== 'Ada') {
        http_response_code(403);
        echo '<div class="row"><div class="col-md-12 text-center"><small class="text-danger">Maaf anda tidak memiliki ijin melakukan proses ini</small></div></div>';
    }else{
        // Hitung jumlah member yang akan dimasukkan ke berkas ekspor.
        $JumlahTotal=mysqli_num_rows(mysqli_query($Conn, "SELECT id_anggota FROM anggota"));
?>
    <div class="row mb-3">
        <div class="col col-md-12 text-center">
            Jumlah Data <br>
            <h2><?php echo "$JumlahTotal"; ?></h2>
        </div>
    </div>
    <div class="row 23">
        <div class="col col-md-12">
            <div class="alert alert-warning text-center">
                <small>Semakin besar data, maka sistem akan membutuhkan waktu lebih lama.</small>
            </div>
        </div>
    </div>
<?php 
    }
?>
