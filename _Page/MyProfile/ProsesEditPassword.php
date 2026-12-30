<?php
    //Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    //Time Now Tmp
    $now=WaktuUtc();
    //ID akses selalu diambil dari sesi agar pengguna hanya dapat mengubah password miliknya
    if(empty($SessionIdAkses)){
        echo '<small class="text-danger">Sesi Akses Sudah Berakhir, Silahkan Login Ulang!</small>';
    }else{
        $id_akses=(int)$SessionIdAkses;
        //Buka hash password akun
        $hash_password=GetDetailData($Conn,'akses','id_akses',$id_akses,'password');
        if(empty($hash_password)){
            echo '<small class="text-danger">Data akses tidak ditemukan</small>';
        }else{
            //Validasi nama tidak boleh kosong
            if(empty($_POST['old_password'])){
                echo '<small class="text-danger">Password Lama Tidak Boleh Kosong</small>';
            }else{
                //Cocokkan password lama dengan hash yang tersimpan
                if(!VerifikasiPassword($_POST['old_password'],$hash_password)){
                    echo '<small class="text-danger">Password Lama Yang Anda Masukan Salah</small>';
                }else{
                    if(empty($_POST['password1'])){
                        echo '<small class="text-danger">Password Tidak Boleh Kosong</small>';
                    }else{
                        //Validasi kontak tidak boleh kosong
                        if($_POST['password1']!==$_POST['password2']){
                            echo '<small class="text-danger">Passwords Tidak Sama</small>';
                        }else{
                            //Validasi jumlah dan jenis karakter password
                            $JumlahKarakterPassword=strlen($_POST['password1']);
                            if($JumlahKarakterPassword>20||$JumlahKarakterPassword<6||!preg_match("/^[a-zA-Z0-9]*$/", $_POST['password1'])){
                                echo '<small class="text-danger">Password Hanya Boleh Terdiri Dari 6-20 karakter</small>';
                            }else{
                                //Simpan password baru dalam bentuk hash dan catat log
                                if(SimpanPasswordAkses($Conn,$id_akses,$_POST['password1'])){
                                    addLog($Conn,$id_akses,$now,'Profil','Ubah Password');
                                    $_SESSION ["NotifikasiSwal"]="Edit Password Berhasil";
                                    echo '<small class="text-success" id="NotifikasiEditPasswordBerhasil">Success</small>';
                                }else{
                                    echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan dan akses</small>';
                                }
                            }
                        }
                    }
                }
            }
        }
    }
?>