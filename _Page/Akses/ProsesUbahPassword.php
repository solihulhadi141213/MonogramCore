<?php
    //Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/SettingGeneral.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    //Harus Login Terlebih Dulu
    if(empty($SessionIdAkses)){
        echo '<small class="text-danger">Sesi Akses Sudah Berakhir, Silahkan Login Ulang!</small>';
    }elseif(IjinAksesSaya($Conn,$SessionIdAkses,'Update Akses Pengguna')!=="Ada"){
        //Hanya pengguna berizin yang boleh mengubah password akun lain
        echo '<small class="text-danger">Maaf anda tidak memiliki ijin melakukan proses ini</small>';
    }else{
        if(empty($_POST['id_akses'])){
            echo '<small class="text-danger">ID Akses tidak boleh kosong</small>';
        }else{
            $id_akses=(int)$_POST['id_akses'];
            //Buka data akses
            $nama_akses=GetDetailData($Conn,'akses','id_akses',$id_akses,'nama_akses');
            //Validasi akun dan password tidak boleh kosong
            if(empty($nama_akses)){
                echo '<small class="text-danger">Data akses tidak ditemukan</small>';
            }elseif(empty($_POST['password1'])){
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
                            addLog($Conn,$SessionIdAkses,WaktuUtc(),'Akses','Ubah Password Akses');
                            echo '<small class="text-success" id="NotifikasiUbahPasswordBerhasil">Success</small>';
                        }else{
                            echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan data</small>';
                        }
                    }
                }
            }
        }
    }
?>