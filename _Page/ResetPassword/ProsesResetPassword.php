<?php
    //Koneksi
    session_start();
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";

    //Waktu sekarang dalam UTC
    $tanggal_sekarang=WaktuUtc();

    //Validasi token CSRF, lalu menangkap email
    if(empty($_SESSION['csrf_token'])||!is_string($_POST['csrf_token'] ?? null)||!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])){
        $validasi_data="Token keamanan tidak valid. Muat ulang halaman dan coba kembali.";
    }elseif(empty($_POST['email'])){
        $validasi_data="Email Tidak Boleh Kosong! Silahkan gunakan tautan yang telah kami kirim ke email anda!";
    }else{

        //Menangkap token
        if(empty($_POST['token'])){
            $validasi_data="Token Tidak Boleh Kosong! Silahkan gunakan tautan yang telah kami kirim ke email anda!";
        }else{

            //Menangkap PasswordBaru1
            if(empty($_POST['PasswordBaru1'])){
                $validasi_data="Password Baru Tidak Boleh Kosong!";
            }else{

                //Menangkap PasswordBaru1
                if(!is_string($_POST['PasswordBaru1'])||$_POST['PasswordBaru1']!==($_POST['PasswordBaru2'] ?? "")){
                    $validasi_data="Password Yang Anda Masukan Tidak Sama!";
                }else{

                    //Validasi Jumlah Karakter
                    if(strlen($_POST['PasswordBaru1'])<6){
                        $validasi_data="Password Yang Anda Masukan Tidak Boleh Kurang Dari 6 Karakter!";
                    }else{
                        if(strlen($_POST['PasswordBaru1'])>20){
                            $validasi_data="Password Yang Anda Masukan Tidak Boleh Lebih Dari 20 Karakter!";
                        }else{
                            $validasi_data="Valid";
                        }
                    }
                }
            }
        }
    }
    if($validasi_data!=="Valid"){
        echo '
            <div class="alert alert-danger">
                <small>'.$validasi_data.'</small>
            </div>
        ';
    }else{
        //Buat Variabel Dan Bersihkan
        $email=validateAndSanitizeInput($_POST['email']);
        $token=validateAndSanitizeInput($_POST['token']);
        $token_hash=hash('sha256', $token);
        $id_akses=0;
        $validasi_proses="Terjadi kesalahan pada saat menyimpan password baru";

        //Validasi token, simpan password, dan hapus token dalam satu transaksi
        $Conn->begin_transaction();
        try{
            //Kunci data token agar tautan tidak dapat dipakai dua kali secara bersamaan
            $stmt=$Conn->prepare("SELECT lupa_password.id_akses, lupa_password.datetime_expired
                FROM lupa_password
                JOIN akses ON akses.id_akses = lupa_password.id_akses
                WHERE akses.email_akses = ? AND lupa_password.code_unik = ? LIMIT 1 FOR UPDATE");
            $stmt->bind_param("ss", $email, $token_hash);
            $stmt->execute();
            $DataLupaPassword=$stmt->get_result()->fetch_assoc();
            $stmt->close();

            if(!$DataLupaPassword){
                $validasi_proses="Kombinasi email dan token yang anda gunakan tidak valid! Silahkan gunakan tautan yang telah kami kirim ke email anda!";
            }elseif($DataLupaPassword["datetime_expired"]<$tanggal_sekarang){
                $validasi_proses="Kombinasi email dan token tersebut sudah tidak berlaku!";
            }else{
                $id_akses=(int)$DataLupaPassword["id_akses"];
                $Update=SimpanPasswordAkses($Conn, $id_akses, $_POST['PasswordBaru1']);

                //Hapus token yang sudah digunakan
                $stmtDel=$Conn->prepare("DELETE FROM lupa_password WHERE id_akses = ?");
                $stmtDel->bind_param("i", $id_akses);
                $Hapus=$stmtDel->execute();
                $stmtDel->close();

                //Keluarkan seluruh sesi login lama milik akun ini
                $kategori="Akses";
                $stmtSesi=$Conn->prepare("DELETE FROM akses_login WHERE id_akses = ? AND kategori = ?");
                $stmtSesi->bind_param("is", $id_akses, $kategori);
                $HapusSesi=$stmtSesi->execute();
                $stmtSesi->close();
                if($Update&&$Hapus&&$HapusSesi&&$Conn->commit()){
                    $validasi_proses="Berhasil";
                }
            }
            if($validasi_proses!=="Berhasil"){
                $Conn->rollback();
            }
        }catch(Throwable $e){
            $Conn->rollback();
            error_log('Reset password: '.$e->getMessage());
        }

        //Tampilkan hasil proses
        if($validasi_proses!=="Berhasil"){
            echo '
                <div class="alert alert-danger">
                    <small>'.$validasi_proses.'</small>
                </div>
            ';
        }else{
            addLog($Conn,$id_akses,$tanggal_sekarang,'Akses','Reset Password');
            echo '
                <div class="alert alert-success">
                    <small id="NotifikasiResetPasswordBerhasil">Success</small>
                </div>
            ';
        }
    }
?>
