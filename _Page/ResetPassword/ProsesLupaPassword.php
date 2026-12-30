<?php
    //Koneksi
    session_start();
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";
    include "../../_Config/SettingEmail.php";

    //Tampilkan pesan kesalahan lalu hentikan proses
    function TolakLupaPassword($pesan){
        echo '<div class="alert alert-danger text-center mb-0"><small>'.$pesan.'</small></div>';
        exit;
    }

    //Validasi token CSRF
    if(empty($_SESSION['csrf_token'])||!is_string($_POST['csrf_token'] ?? null)||!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])){
        TolakLupaPassword('Token keamanan tidak valid. Muat ulang halaman dan coba kembali.');
    }
    session_write_close();

    //Validasi email
    $email=is_string($_POST['email'] ?? null) ? trim($_POST['email']) : "";
    if($email===""){
        TolakLupaPassword('Email tidak boleh kosong.');
    }
    if(filter_var($email, FILTER_VALIDATE_EMAIL)===false){
        TolakLupaPassword('Format email tidak valid.');
    }
    $email=validateAndSanitizeInput($email);

    //Tautan tidak dapat dikirim tanpa profil email gateway yang aktif
    if($password_gateway===""){
        TolakLupaPassword('Layanan email belum tersedia. Silahkan hubungi administrator.');
    }

    //Tautan di email harus lengkap, sehingga base_url pada pengaturan umum wajib terisi
    $base_url=rtrim(trim((string)$base_url), '/');
    if(!preg_match('/^https?:\/\//i', $base_url)||filter_var($base_url, FILTER_VALIDATE_URL)===false){
        TolakLupaPassword('Alamat aplikasi (Base URL) belum diatur. Silahkan hubungi administrator.');
    }

    //Waktu permintaan dan batas berlaku tautan (1 hari) dalam UTC
    $tanggal=WaktuUtc();
    $tanggal_expired=calculateExpirationTimeFromDateTime($tanggal, 24*60*60*1000);
    $batas_jeda=gmdate('Y-m-d H:i:s', time()-60);

    //Buat kode unik acak 36 karakter, simpan hanya hash-nya di database
    $code_unik=bin2hex(random_bytes(18));
    $code_unik_hash=hash('sha256', $code_unik);
    $DataAkses=null;
    $KirimEmail=false;

    $Conn->begin_transaction();
    try{
        //Kunci data akun agar permintaan bersamaan tidak melewati batas satu email per menit
        $stmt=$Conn->prepare("SELECT id_akses, nama_akses, email_akses FROM akses WHERE email_akses = ? LIMIT 1 FOR UPDATE");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $DataAkses=$stmt->get_result()->fetch_assoc();
        $stmt->close();

        if($DataAkses){
            $id_akses=(int)$DataAkses['id_akses'];

            //Periksa permintaan terakhir dalam satu menit
            $stmt=$Conn->prepare("SELECT id_lupa_password FROM lupa_password WHERE id_akses = ? AND datetime_dibuat > ? LIMIT 1");
            $stmt->bind_param("is", $id_akses, $batas_jeda);
            $stmt->execute();
            $BaruDiminta=$stmt->get_result()->fetch_assoc();
            $stmt->close();

            if(!$BaruDiminta){
                //Ganti permintaan lama agar hanya satu tautan yang berlaku
                $stmt=$Conn->prepare("DELETE FROM lupa_password WHERE id_akses = ?");
                $stmt->bind_param("i", $id_akses);
                $stmt->execute();
                $stmt->close();

                $stmt=$Conn->prepare("INSERT INTO lupa_password (id_akses, datetime_dibuat, datetime_expired, code_unik) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("isss", $id_akses, $tanggal, $tanggal_expired, $code_unik_hash);
                $stmt->execute();
                $stmt->close();
                $KirimEmail=true;
            }
        }
        $Conn->commit();
    }catch(Throwable $e){
        $Conn->rollback();
        error_log('Lupa password: '.$e->getMessage());
        TolakLupaPassword('Terjadi kesalahan pada sistem. Silahkan coba kembali.');
    }

    //Jawaban selalu sama untuk email terdaftar, tidak terdaftar, maupun dalam masa jeda.
    //Jawaban dikirim sebelum email diproses agar lama respons juga tidak membocorkan keberadaan akun.
    $jawaban='<span class="d-none" id="NotifikasiLupaPasswordBerhasil">Success</span>';
    if(function_exists('fastcgi_finish_request')){
        echo $jawaban;
        fastcgi_finish_request();
    }else{
        ignore_user_abort(true);
        while(ob_get_level()>0){
            ob_end_clean();
        }
        header('Connection: close');
        header('Content-Length: '.strlen($jawaban));
        echo $jawaban;
        flush();
    }
    if(!$KirimEmail){
        exit;
    }

    //Persiapkan isi email; waktu ditampilkan menurut zona waktu perangkat pengguna
    $tanggal_lokal=UtcKeLokal($tanggal, 'd/m/Y H:i:s T', $_POST['local_timezone_user'] ?? "");
    $nama_tujuan=$DataAkses['nama_akses'];
    $subjek="Tautan Reset Password ($title_page)";
    $link_reset_password=htmlspecialchars("$base_url/Login.php?Page=ResetPassword&email=".urlencode($DataAkses['email_akses'])."&token=$code_unik", ENT_QUOTES, 'UTF-8');
    $pesan='
        Dear <b>'.htmlspecialchars($nama_tujuan, ENT_QUOTES, 'UTF-8', false).'</b><br>
        Anda telah mengajukan tautan lupa password kepada kami pada tanggal '.$tanggal_lokal.'.
        Klik tautan <b>Reset Password</b> berikut ini, kemudian isi form dengan password baru anda.
        <a href="'.$link_reset_password.'">Reset Password</a>.
        <br>
        Apabila tautan tidak muncul gunakan URL berikut : <i>'.$link_reset_password.'</i>
        <br>
        Tautan berlaku selama 1 hari. Abaikan email ini jika anda tidak memintanya.
    ';

    //Kirim email menggunakan profil gateway yang aktif
    $kirim=SendEmail($nama_tujuan,$DataAkses['email_akses'],$subjek,$pesan,$email_gateway,$password_gateway,$url_provider,$nama_pengirim,$port_gateway,$url_service);
    if($kirim==="Success"){
        addLog($Conn,$id_akses,$tanggal,'Akses','Kirim Tautan Reset Password');
    }else{
        //Hapus tautan yang gagal dikirim agar pengguna dapat langsung mencoba kembali
        error_log('Lupa password: '.$kirim);
        addLog($Conn,$id_akses,$tanggal,'Akses','Gagal Kirim Tautan Reset Password');
        $stmt=$Conn->prepare("DELETE FROM lupa_password WHERE id_akses = ? AND code_unik = ?");
        $stmt->bind_param("is", $id_akses, $code_unik_hash);
        $stmt->execute();
        $stmt->close();
    }
?>
