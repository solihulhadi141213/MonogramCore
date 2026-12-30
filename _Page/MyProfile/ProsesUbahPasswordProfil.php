<?php
    //Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/SettingGeneral.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    //Harus Login Terlebih Dulu
    if(empty($SessionIdAkses)){
        echo '<small class="text-danger">Sesi Akses Sudah Berakhir, Silahkan Login Ulang!</small>';
    }else{
        $id_akses=(int)$SessionIdAkses;
        //Validasi Password tidak boleh kosong
        if(empty($_POST['password1'])){
            echo '<small class="text-danger">Password tidak boleh kosong</small>';
        }else{
            if($_POST['password1']!==$_POST['password2']){
                echo '<small class="text-danger">Password tidak sama</small>';
            }else{
                //Validasi jumlah dan jenis karakter password
                $JumlahKarakterPassword=strlen($_POST['password1']);
                if($JumlahKarakterPassword>20||$JumlahKarakterPassword<6||!preg_match("/^[a-zA-Z0-9]*$/", $_POST['password1'])){
                    echo '<small class="text-danger">Password hanya boleh terdiri dari 6-20 karakter numerik dan huruf</small>';
                }else{
                    //Simpan password baru dalam bentuk hash dan catat log
                    if(SimpanPasswordAkses($Conn,$id_akses,$_POST['password1'])){
                        addLog($Conn,$id_akses,WaktuUtc(),'Profil','Ubah Password');
                        $_SESSION ["NotifikasiSwal"]="Ubah Password Berhasil";
                        echo '<small class="text-success" id="NotifikasiUbahPasswordProfilBerhasil">Success</small>';
                    }else{
                        echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan data</small>';
                    }
                }
            }
        }
    }
?>