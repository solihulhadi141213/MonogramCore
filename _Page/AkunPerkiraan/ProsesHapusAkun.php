<?php
    //Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    date_default_timezone_set('Asia/Jakarta');
    //Validasi Variebl yang ditangkap
    //Cek Akses
    if(empty($SessionIdAkses)){
        echo '<code>Sesi Akses Sudah Berakhir. Silahkan Login Ulang!</code>';
    }else{
        if(empty($_POST['id_perkiraan'])){
            echo '<code>ID Perkiraan Tidak Boleh Kosong!</code>';
        }else{
            $id_perkiraan=$_POST['id_perkiraan'];
            $id_perkiraan=validateAndSanitizeInput($id_perkiraan);
            //Buka Data
            $level=GetDetailData($Conn,'akun_perkiraan','id_perkiraan',$id_perkiraan,'level');
            $kode=GetDetailData($Conn,'akun_perkiraan','id_perkiraan',$id_perkiraan,'kode');
            $nama=GetDetailData($Conn,'akun_perkiraan','id_perkiraan',$id_perkiraan,'nama');
            //Hapus Akun
            $HapusAkun = mysqli_query($Conn, "DELETE FROM akun_perkiraan WHERE id_perkiraan='$id_perkiraan'") or die(mysqli_error($Conn));
            if($HapusAkun){
                //Catat Log
                addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Akun Perkiraan', 'Hapus Akun Perkiraan');
                echo '<small class="text-success" id="NotifikasiHapusAkunBerhasil">Success</small>';
            }else{
                echo '<code>Tejadi kesalahan pada saat menghapus akun perkiraan</code>';
            }
        }
    }
?>