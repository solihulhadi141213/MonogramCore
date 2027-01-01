<?php
    //Special Captcha
    function GenerateCaptcha($length) {
        $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // Menghindari karakter ambigu
        $captcha = '';
        for ($i = 0; $i < $length; $i++) {
            $captcha .= $characters[rand(0, strlen($characters) - 1)];
        }
        return $captcha;
    }
    function GenerateKodeBarang($length){
        $token = "";
        $codeAlphabet= "0123456789";
        $max = strlen($codeAlphabet); // edited
        
        for ($i=0; $i < $length; $i++) {
            $token .= $codeAlphabet[random_int(0, $max-1)];
        }
        return $token;
    }
    //Membuat Token
    function GenerateToken($length) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $randomString = '';
        $charLength = strlen($characters);
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charLength - 1)];
        }
        return $randomString;
    }

    //Membuat Randome String
    function generateRandomString($length) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $randomString = '';
        $charLength = strlen($characters);
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charLength - 1)];
        }
        return $randomString;
    }

    //Membersihkan Variabel
    function validateAndSanitizeInput($input) {
        // Menghapus karakter yang tidak diinginkan
        $input = trim($input);
        $input = stripslashes($input);
        $input = htmlspecialchars($input);
        $input = addslashes($input);
        return $input;
    }

    // Membuat sesi login tunggal untuk sebuah akun; sesi lama akun tersebut diakhiri. Mengembalikan true jika berhasil.
    function BuatSesiLogin($Conn, $id_akses, $zona, $keteranganLog = 'Login') {
        $kategori     = 'Akses';
        $sekarang     = WaktuUtc();
        $kedaluwarsa  = calculateExpirationTimeFromDateTime($sekarang, 60 * 60 * 1000);
        $token        = bin2hex(random_bytes(16));

        // Hapus token lama lalu simpan token baru beserta zona waktu perangkat user
        $stmt = $Conn->prepare("DELETE FROM akses_login WHERE id_akses = ? AND kategori = ?");
        $stmt->bind_param("is", $id_akses, $kategori);
        $stmt->execute();
        $stmt->close();
        $stmt = $Conn->prepare("INSERT INTO akses_login (id_akses, kategori, token, date_creat, date_expired, local_timezone_user) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $id_akses, $kategori, $token, $sekarang, $kedaluwarsa, $zona);
        $berhasil = $stmt->execute();
        $stmt->close();
        if (!$berhasil) {
            return false;
        }
        addLog($Conn, $id_akses, $sekarang, 'Akses', $keteranganLog);

        // ID sesi diganti agar ID yang dikenal sebelum login tidak dapat dipakai
        session_regenerate_id(true);
        $_SESSION['mode_akses']          = $kategori;
        $_SESSION['id_akses']            = $id_akses;
        $_SESSION['login_token']         = $token;
        $_SESSION['local_timezone_user'] = $zona;
        $_SESSION['NotifikasiSwal']      = 'Login Berhasil';
        return true;
    }

    // Membuat hash password yang aman (salt acak sudah termasuk di dalam hash)
    function BuatHashPassword($password) {
        return password_hash((string)$password, PASSWORD_DEFAULT);
    }

    // Aturan password baru untuk akun, profil, dan reset password. Batas 64 karakter karena bcrypt hanya membaca 72 byte pertama.
    const MINIMAL_PASSWORD  = 6;
    const MAKSIMAL_PASSWORD = 64;
    const ATURAN_PASSWORD   = 'Password harus terdiri dari 6-64 karakter berupa huruf, angka, atau simbol tanpa spasi.';

    // Memeriksa password baru beserta pengulangannya; mengembalikan alasan penolakan atau teks kosong jika sesuai
    function PeriksaPasswordBaru($password, $ulangi) {
        if (!is_string($password) || !preg_match('/^[\x21-\x7E]{' . MINIMAL_PASSWORD . ',' . MAKSIMAL_PASSWORD . '}$/D', $password)) {
            return ATURAN_PASSWORD;
        }
        return $password === $ulangi ? '' : 'Konfirmasi password tidak sama.';
    }

    // Memeriksa apakah hash masih memakai format lama (MD5, 32 karakter heksadesimal)
    function HashPasswordLama($hash) {
        return preg_match('/^[a-f0-9]{32}$/i', (string)$hash) === 1;
    }

    // Mencocokkan password dengan hash, termasuk hash MD5 lama selama masa migrasi
    function VerifikasiPassword($password, $hash) {
        $password = (string)$password;
        $hash     = (string)$hash;
        if (!HashPasswordLama($hash)) {
            return password_verify($password, $hash);
        }

        // Proses lama membersihkan password sebelum MD5, sedangkan install.php tidak
        $hash         = strtolower($hash);
        $passwordLama = htmlspecialchars(stripslashes(trim($password)));
        return hash_equals($hash, md5($password)) || hash_equals($hash, md5($passwordLama));
    }

    // Menyimpan password baru milik akun pada tabel akses dalam bentuk hash
    function SimpanPasswordAkses($Conn, $id_akses, $password) {
        $hash = BuatHashPassword($password);
        $now  = WaktuUtc();
        $stmt = $Conn->prepare("UPDATE akses SET password = ?, datetime_update = ? WHERE id_akses = ?");
        if ($stmt === false) {
            return false;
        }
        $stmt->bind_param("ssi", $hash, $now, $id_akses);
        $Update = $stmt->execute();
        $stmt->close();
        return $Update;
    }

    //Data Detail
    function GetDetailData($Conn, $Tabel, $Param, $Value, $Colom) {
        // Validasi input yang diperlukan
        if (empty($Conn)) {
            return "No Database Connection";
        }
        if (empty($Tabel)) {
            return "No Table Selected";
        }
        if (empty($Param)) {
            return "No Parameter Selected";
        }
        if (empty($Value)) {
            return "No Value Provided";
        }
        if (empty($Colom)) {
            return "No Column Selected";
        }
    
        // Validasi nama tabel dan kolom agar hanya mengandung karakter identifier yang aman
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $Tabel) || !preg_match('/^[a-zA-Z0-9_]+$/', $Param) || !preg_match('/^[a-zA-Z0-9_]+$/', $Colom)) {
            return "Invalid Identifier";
        }
    
        // Menggunakan prepared statement
        $Qry = $Conn->prepare("SELECT `$Colom` FROM `$Tabel` WHERE `$Param` = ?");
        if ($Qry === false) {
            return "Query Preparation Failed: " . $Conn->error;
        }
    
        // Bind parameter
        $Qry->bind_param("s", $Value);
    
        // Eksekusi query
        if (!$Qry->execute()) {
            return "Query Execution Failed: " . $Qry->error;
        }
    
        // Mengambil hasil
        $Result = $Qry->get_result();
        $Data = $Result->fetch_assoc();
    
        // Menutup statement
        $Qry->close();
    
        // Mengembalikan hasil
        if (empty($Data[$Colom])) {
            return "";
        } else {
            return $Data[$Colom];
        }
    }
    
    // Waktu UTC saat ini untuk disimpan ke database
    function WaktuUtc(){
        return gmdate('Y-m-d H:i:s');
    }

    // Kembalikan zona waktu yang valid, atau Asia/Jakarta jika tidak dikenal
    function ValidasiZonaWaktu($zona){
        $zona = is_string($zona) ? trim($zona) : "";
        return in_array($zona, DateTimeZone::listIdentifiers(), true) ? $zona : 'Asia/Jakarta';
    }

    // Zona waktu pengguna yang sedang login (akses_login.local_timezone_user)
    function ZonaWaktuUser(){
        return ValidasiZonaWaktu($GLOBALS['DataAksesLogin']['local_timezone_user'] ?? $_SESSION['local_timezone_user'] ?? "");
    }

    // Waktu saat ini menurut zona waktu pengguna, misalnya untuk nilai awal form
    function WaktuLokal($format='Y-m-d H:i:s'){
        $waktu = new DateTime('now', new DateTimeZone(ZonaWaktuUser()));
        return $waktu->format($format);
    }

    // Ubah waktu UTC dari database menjadi waktu lokal untuk ditampilkan
    function UtcKeLokal($waktu,$format='d/m/Y H:i:s T',$zona=null){
        if (empty($waktu) || strpos($waktu, '0000-00-00') === 0) {
            return "-";
        }
        try {
            $hasil = new DateTime($waktu, new DateTimeZone('UTC'));
        } catch (Exception $e) {
            return "-";
        }
        $hasil->setTimezone(new DateTimeZone($zona === null ? ZonaWaktuUser() : ValidasiZonaWaktu($zona)));
        return $hasil->format($format);
    }

    // Ubah tanggal/waktu lokal pengguna menjadi UTC untuk disimpan; "" jika formatnya tidak valid
    function LokalKeUtc($waktu){
        $waktu = trim((string)$waktu);
        if (strlen($waktu) === 10) {
            $waktu .= ' 00:00:00';
        }
        $hasil = DateTime::createFromFormat('!Y-m-d H:i:s', $waktu, new DateTimeZone(ZonaWaktuUser()));
        if ($hasil === false || $hasil->format('Y-m-d') !== substr($waktu, 0, 10)) {
            return "";
        }
        $hasil->setTimezone(new DateTimeZone('UTC'));
        return $hasil->format('Y-m-d H:i:s');
    }

    // Rentang UTC [awal, akhir) dari tahun (Y), bulan (Y-m), atau tanggal (Y-m-d) lokal; null jika tidak valid
    function RentangUtc($periode){
        if (!preg_match('/^(\d{4})(?:-(\d{2})(?:-(\d{2}))?)?$/', trim((string)$periode), $bagian)) {
            return null;
        }
        $bulan = $bagian[2] ?? '01';
        $hari = $bagian[3] ?? '01';
        if (!checkdate((int)$bulan, (int)$hari, (int)$bagian[1])) {
            return null;
        }
        $satuan = isset($bagian[3]) ? 'day' : (isset($bagian[2]) ? 'month' : 'year');
        $awal = new DateTimeImmutable("$bagian[1]-$bulan-$hari 00:00:00", new DateTimeZone(ZonaWaktuUser()));
        $utc = new DateTimeZone('UTC');
        return [
            $awal->setTimezone($utc)->format('Y-m-d H:i:s'),
            $awal->modify("+1 $satuan")->setTimezone($utc)->format('Y-m-d H:i:s')
        ];
    }

    // Syarat SQL untuk mencari kolom waktu UTC berdasarkan periode lokal; "0" (tidak ada) jika tidak valid
    // $kolom harus berasal dari kode atau daftar kolom yang diizinkan, bukan langsung dari input
    function SyaratWaktuUtc($kolom,$periode){
        $rentang = RentangUtc($periode);
        return $rentang === null ? "0" : "($kolom >= '$rentang[0]' AND $kolom < '$rentang[1]')";
    }

    //Loging
    // Waktu log selalu memakai UTC saat ini; $datetime_log dipertahankan agar pemanggil lama tetap berjalan
    function addLog($Conn,$id_akses,$datetime_log,$kategori_log,$deskripsi_log){
        if (empty($Conn)) {
            return "Input Log Gagal";
        }
        $datetime_log = WaktuUtc();
        $stmt = $Conn->prepare("INSERT INTO log (
            id_akses,
            datetime_log,
            kategori_log,
            deskripsi_log
        ) VALUES (?, ?, ?, ?)");
        if ($stmt === false) {
            return "Input Log Gagal";
        }
        $stmt->bind_param("ssss", $id_akses, $datetime_log, $kategori_log, $deskripsi_log);
        $Input = $stmt->execute();
        $stmt->close();
        if($Input){
            $Response="Success";
        }else{
            $Response="Input Log Gagal";
        }
        return $Response;
    }
    
    //Membuat Randome Number
    function generateRandomNumber($length) {
        $characters = '0123456789';
        $randomString = '';
        $charLength = strlen($characters);
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charLength - 1)];
        }
        return $randomString;
    }
    //Send Email
    // Mengembalikan "Success" jika terkirim, atau pesan kesalahan yang aman ditampilkan
    function SendEmail($NamaTujuan,$EmailTujuan,$Subjek,$Pesan,$email_gateway,$password_gateway,$url_provider,$nama_pengirim,$port_gateway,$url_service) {
        // Pastikan seluruh data pesan dan parameter gateway terisi
        $wajib = [
            "Nama tujuan"        => $NamaTujuan,
            "Email tujuan"       => $EmailTujuan,
            "Subjek"             => $Subjek,
            "Isi pesan"          => $Pesan,
            "Akun email gateway" => $email_gateway,
            "Password email"     => $password_gateway,
            "URL provider"       => $url_provider,
            "Nama pengirim"      => $nama_pengirim,
            "Port"               => $port_gateway,
            "URL service"        => $url_service
        ];
        foreach ($wajib as $label => $nilai) {
            if (trim((string)$nilai) === '') {
                return $label . " tidak boleh kosong!";
            }
        }

        // Kirim data ke layanan email dengan verifikasi sertifikat server
        $json = json_encode([
            "subjek"              => (string)$Subjek,
            "email_asal"          => (string)$email_gateway,
            "password_email_asal" => (string)$password_gateway,
            "url_provider"        => (string)$url_provider,
            "nama_pengirim"       => (string)$nama_pengirim,
            "email_tujuan"        => (string)$EmailTujuan,
            "nama_tujuan"         => (string)$NamaTujuan,
            "pesan"               => (string)$Pesan,
            "port"                => (string)$port_gateway
        ]);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, (string)$url_service);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Accept: application/json']);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        // Nilai 16 = CURLSSLOPT_NATIVE_CA (konstanta baru tersedia sejak PHP 8.2)
        curl_setopt($ch, CURLOPT_SSL_OPTIONS, 16);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $content = curl_exec($ch);
        if ($content === false) {
            error_log('Email gateway: ' . curl_error($ch));
            return "Layanan email tidak dapat dihubungi.";
        }

        // Layanan dapat menulis log SMTP sebelum JSON, sehingga hanya JSON terakhir yang dibaca
        $hasil = json_decode(trim($content), true);
        if (!is_array($hasil) && preg_match('/\{\s*"code".*\}\s*$/s', $content, $cocok)) {
            $hasil = json_decode($cocok[0], true);
        }
        if (is_array($hasil) && (string)($hasil['code'] ?? '') === '200') {
            return "Success";
        }
        $pesanLayanan = is_array($hasil) && is_string($hasil['pesan'] ?? null) ? $hasil['pesan'] : 'Respons tidak dikenali';
        error_log('Email gateway: ' . substr($pesanLayanan, 0, 200));
        return "Email gagal dikirim. Periksa kembali parameter email gateway.";
    }

    // Mengambil kunci enkripsi password email (32 byte, base64) dari .env
    function KunciEnkripsiEmail() {
        global $envConfig;
        $kunci = base64_decode($envConfig['EMAIL_ENCRYPTION_KEY'] ?? '', true);
        return ($kunci !== false && strlen($kunci) === 32) ? $kunci : '';
    }

    // Mengenkripsi password email dengan AES-256-GCM; mengembalikan false jika gagal
    function EnkripsiPasswordEmail($password) {
        $kunci = KunciEnkripsiEmail();
        if ($kunci === '') {
            return false;
        }
        $iv     = random_bytes(12);
        $tag    = '';
        $cipher = openssl_encrypt((string)$password, 'aes-256-gcm', $kunci, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        return $cipher === false ? false : 'v1:' . base64_encode($iv . $tag . $cipher);
    }

    // Mendekripsi password email; mengembalikan false jika kunci salah atau data berubah
    function DekripsiPasswordEmail($tersimpan) {
        $kunci = KunciEnkripsiEmail();
        if ($kunci === '' || strncmp((string)$tersimpan, 'v1:', 3) !== 0) {
            return false;
        }
        $data = base64_decode(substr($tersimpan, 3), true);
        if ($data === false || strlen($data) < 29) {
            return false;
        }
        return openssl_decrypt(substr($data, 28), 'aes-256-gcm', $kunci, OPENSSL_RAW_DATA, substr($data, 0, 12), substr($data, 12, 16));
    }
    //Delete Data
    function DeleteData($Conn,$NamaDb,$NamaParam,$IdParam){
        if (empty($Conn)) {
            return "Hapus Data Gagal";
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $NamaDb) || !preg_match('/^[a-zA-Z0-9_]+$/', $NamaParam)) {
            return "Hapus Data Gagal";
        }
        $stmt = $Conn->prepare("DELETE FROM `$NamaDb` WHERE `$NamaParam` = ?");
        if ($stmt === false) {
            return "Hapus Data Gagal";
        }
        $stmt->bind_param("s", $IdParam);
        $HapusData = $stmt->execute();
        $stmt->close();
        if($HapusData){
            $Response="Success";
        }else{
            $Response="Hapus Data Gagal";
        }
        return $Response;
    }
    function NamaHari($no){
        if($no==1){
            $Response="Senin";
        }else{
            if($no==2){
                $Response="Selasa";
            }else{
                if($no==3){
                    $Response="Rabu";
                }else{
                    if($no==4){
                        $Response="Kamis";
                    }else{
                        if($no==5){
                            $Response="Jumat";
                        }else{
                            if($no==6){
                                $Response="Sabtu";
                            }else{
                                if($no==7){
                                    $Response="Minggu";
                                }else{
                                    $Response="None";
                                }
                            }
                        }
                    }
                }
            }
        }
        return $Response;
    }
    function checkImageGifExists($jsonString,$type) {
        // Mengurai string JSON menjadi array PHP
        $data = json_decode($jsonString, true);
    
        // Pengecekan apakah $type ada dalam salah satu elemen array
        foreach ($data as $item) {
            if ($item['type'] === $type) {
                return true; // Jika ditemukan, kembalikan true
            }
        }
    
        return false; // Jika tidak ditemukan, kembalikan false
    }
    function MimeTiTipe($mim) {
        $Referensi = [
            ['name' => 'PDF', 'type' => 'application/pdf'],
            ['name' => 'XLS', 'type' => 'application/vnd.ms-excel'],
            ['name' => 'XLSX', 'type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            ['name' => 'CSV1', 'type' => 'text/csv'],
            ['name' => 'CSV2', 'type' => 'application/csv'],
            ['name' => 'CSV3', 'type' => 'text/plain'],
            ['name' => 'DOC', 'type' => 'application/msword'],
            ['name' => 'DOCX', 'type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            ['name' => 'JPEG', 'type' => 'image/jpeg'],
            ['name' => 'PNG', 'type' => 'image/png'],
            ['name' => 'GIF', 'type' => 'image/gif'],
        ];
        foreach ($Referensi as $item) {
            if ($item['type'] === $mim) {
                $matchedIds[] = $item['name'];
            }
        }
        $NamaFile=implode(', ', $matchedIds);
        return $NamaFile;
    }
    
    function validateUploadedFile($file,$size) {
        // Tipe file yang diperbolehkan
        $allowedMimeTypes = [
            'image/jpeg', // Untuk file .jpg dan .jpeg
            'image/png',  // Untuk file .png
            'image/gif',  // Untuk file .gif
        ];
    
        // Maksimal ukuran file (5MB, misalnya)
        $maxFileSize = $size * 1024 * 1024; // 5MB dalam byte
    
        // Periksa apakah file diunggah tanpa error
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return "Terjadi kesalahan saat mengunggah file.";
        }
    
        // Periksa ukuran file
        if ($file['size'] > $maxFileSize) {
            return "Ukuran file terlalu besar. Maksimal 5MB.";
        }
    
        // Dapatkan MIME type file
        $fileMimeType = mime_content_type($file['tmp_name']);
    
        // Validasi tipe MIME
        if (!in_array($fileMimeType, $allowedMimeTypes)) {
            return "Tipe file tidak valid. Hanya JPG, JPEG, PNG, dan GIF yang diperbolehkan.";
        }
    
        // Jika semua validasi lolos
        return true;
    }
    function validateDate($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, $date);
        // Pastikan format sesuai dan tanggal valid (misalnya tidak ada 30 Februari)
        return $d && $d->format($format) === $date;
    }
    function IjinAksesSaya($Conn,$SessionIdAkses,$KodeFitur){
        if (empty($Conn)) {
            return "Tidak Ada";
        }
        $stmt = $Conn->prepare("SELECT id_akses FROM akses_ijin WHERE id_akses = ? AND kode = ?");
        if ($stmt === false) {
            return "Tidak Ada";
        }
        $stmt->bind_param("ss", $SessionIdAkses, $KodeFitur);
        if (!$stmt->execute()) {
            $stmt->close();
            return "Tidak Ada";
        }
        $Result = $stmt->get_result();
        $DataParam = $Result->fetch_assoc();
        $stmt->close();
        if(empty($DataParam['id_akses'])){
            $Response="Tidak Ada";
        }else{
            $Response="Ada";
        }
        return $Response;
    }
    function CekFiturEntitias($Conn,$uuid_akses_entitas,$id_akses_fitur){
        if (empty($Conn)) {
            return "Tidak Ada";
        }
        $stmt = $Conn->prepare("SELECT id_akses_referensi FROM akses_referensi WHERE uuid_akses_entitas = ? AND id_akses_fitur = ?");
        if ($stmt === false) {
            return "Tidak Ada";
        }
        $stmt->bind_param("ss", $uuid_akses_entitas, $id_akses_fitur);
        if (!$stmt->execute()) {
            $stmt->close();
            return "Tidak Ada";
        }
        $Result = $stmt->get_result();
        $DataParam = $Result->fetch_assoc();
        $stmt->close();
        if(empty($DataParam['id_akses_referensi'])){
            $Response="Tidak Ada";
        }else{
            $Response="Ada";
        }
        return $Response;
    }
    function CheckParameterOnJson($jsonString,$type,$parameter) {
        // Mengurai string JSON menjadi array PHP
        $data = json_decode($jsonString, true);
    
        // Pengecekan apakah $type ada dalam salah satu elemen array
        foreach ($data as $item) {
            if ($item[$parameter] === $type) {
                return true; // Jika ditemukan, kembalikan true
            }
        }
    
        return false; // Jika tidak ditemukan, kembalikan false
    }
    function ValidasiKutip($string) {
        // Pola untuk mendeteksi tanda kutip tunggal atau ganda
        $pola = "/['\"]/";
    
        // Menggunakan preg_match untuk mengecek apakah string mengandung tanda kutip
        if (preg_match($pola, $string)) {
            return false; // String mengandung tanda kutip
        } else {
            return true; // String tidak mengandung tanda kutip
        }
    }
    function ValidasiHanyaAngka($string) {
        // Pola untuk mendeteksi hanya angka
        $pola = "/^\d+$/";
    
        // Menggunakan preg_match untuk mengecek apakah string hanya mengandung angka
        return preg_match($pola, $string);
    }
    function formatRupiah($angka,$mata_uang,$zero_padding) {
        return ''.$mata_uang.' ' . number_format($angka, $zero_padding, ',', '.');
    }
    // Function to get value by UID
    function getValueByUid($data, $uid) {
        foreach ($data as $item) {
            if ($item['uid'] == $uid) {
                return $item['value'];
            }
        }
        return null;
    }
    // Function to get value by UID
    function SearchStringIntoArray($data, $keyword) {
        foreach ($data as $item) {
            if ($item== $keyword) {
                return true;
            }
        }
        return false;
    }
    function GetSometingByKeyword($DatArray,$keyword_by,$keyword,$value_parameter) {
        foreach ($DatArray as $item) {
            if ($item[$keyword_by] == $keyword) {
                return $item[$value_parameter];
            }
        }
        return null;
    }
    function ValidasiRekening($input) {
        // Cek apakah input hanya berisi angka
        if (!ctype_digit($input)) {
            return "Nomor Rekening harus berisi angka saja.";
        }
    
        // Cek apakah panjang input tidak lebih dari 20 karakter
        if (strlen($input) > 20) {
            return "Nomor Rekening tidak boleh lebih dari 20 karakter.";
        }
    
        return "Valid";
    }
    function ValidasiBank($input) {
        // Cek apakah input hanya berisi huruf dan spasi
        if (!preg_match('/^[a-zA-Z\s]*$/', $input)) {
            return "Nama Bank hanya boleh berisi huruf dan spasi.";
        }
    
        // Cek apakah panjang input tidak lebih dari 20 karakter
        if (strlen($input) > 20) {
            return "Nama Bank tidak boleh lebih dari 20 karakter.";
        }
    
        return "Valid";
    }
    function ValidasiKontak($input) {
        // Cek apakah input hanya berisi huruf dan spasi
        if (!preg_match('/^[0-9]*$/', $input)) {
            return "Kontak hanya boleh berisi huruf dan spasi.";
        }
    
        // Cek apakah panjang input tidak lebih dari 20 karakter
        if (strlen($input) > 20) {
            return "Kontak tidak boleh lebih dari 20 karakter.";
        }
    
        return "Valid";
    }
    function maskAccountNumber($accountNumber) {
        // Hitung panjang nomor rekening
        $length = strlen($accountNumber);
        
        // Ambil 4 digit terakhir
        $lastFourDigits = substr($accountNumber, -4);
        
        // Buat string bintang dengan panjang sesuai
        $maskedPart = str_repeat('*', $length - 4);
        
        // Gabungkan bagian yang di-mask dengan 4 digit terakhir
        return $maskedPart . $lastFourDigits;
    }
    function TokenValidation($input) {
        // Cek apakah input hanya berisi angka dan huruf
        if (!preg_match('/^[a-zA-Z0-9]*$/', $input)) {
            return "Input hanya boleh berisi huruf dan angka.";
        }
    
        // Cek apakah panjang input tidak lebih dari 20 karakter
        if (strlen($input) > 20) {
            return "Input tidak boleh lebih dari 20 karakter.";
        }
    
        return "Valid";
    }
    //Creat Captcha
    function CreatCaptcha($Conn) {
        date_default_timezone_set("Asia/Jakarta");
        $now=date('Y-m-d H:i:s');
        //hasil kode acak disimpan di $code
        $length=6;
        $Captcha = "";
        $codeAlphabet = "ABCDEFGHJKLMNPQRSTUVWXYZ";
        $codeAlphabet.= "abcdefghijkmnpqrstuvwxyz";
        $codeAlphabet.= "23456789";
        $max = strlen($codeAlphabet); // edited
        for ($i=0; $i < $length; $i++) {
            $Captcha .= $codeAlphabet[random_int(0, $max-1)];
        }
        //Ubah ke md5
        $CodeMd5=md5($Captcha);
        //Menghapus Kode Captcha Yang expired
        $expired=date('Y-m-d H:i:s', time() - 60);
        $stmtDelete = $Conn->prepare("DELETE FROM log_captcha WHERE datetime_creat < ?");
        if ($stmtDelete !== false) {
            $stmtDelete->bind_param("s", $expired);
            $stmtDelete->execute();
            $stmtDelete->close();
        }
        //Simpan Ke Database
        $stmtInsert = $Conn->prepare("INSERT INTO log_captcha (
            datetime_creat,
            captcha
        ) VALUES (?, ?)");
        if ($stmtInsert !== false) {
            $stmtInsert->bind_param("ss", $now, $CodeMd5);
            $InputCaptcha = $stmtInsert->execute();
            $stmtInsert->close();
        } else {
            $InputCaptcha = false;
        }
        if($InputCaptcha){
            $CaptchaFix=$Captcha;
        }else{
            $CaptchaFix="";
        }
        return $CaptchaFix;
    }
    function hitung_usia($tanggal_lahir) {
        $birthDate = new DateTime($tanggal_lahir);
        $today = new DateTime("today");
        if ($birthDate > $today) {
            exit("Usia tidak valid");
        }
        $y = $today->diff($birthDate)->y;
        $m = $today->diff($birthDate)->m;
        $d = $today->diff($birthDate)->d;
    
        if ($y > 0) {
            return $y." tahun";
        } else if ($m > 0) {
            return $m." bulan";
        } else {
            return $d." hari";
        }
    }
    function ValidasiTanggal($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
    function calculateExpirationTimeFromDateTime($dateTime, $milliseconds) {
        // Membuat objek DateTime dari string input
        $date = new DateTime($dateTime);
    
        // Mengonversi milidetik ke detik dan mikrodetik
        $seconds = floor($milliseconds / 1000);
        $microseconds = ($milliseconds % 1000) * 1000;
    
        // Menambahkan detik dan mikrodetik ke objek DateTime
        $date->add(new DateInterval("PT{$seconds}S"));
        // Menambahkan mikrodetik menggunakan metode modify
        $date->modify("+{$microseconds} microseconds");
    
        // Mengembalikan waktu kedaluwarsa dalam format YYYY-mm-dd HH:ii:ss.uuu
        return $date->format('Y-m-d H:i:s');
    }
    function generateUuidV1() {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $length = 36;
        $uuid = '';
        for ($i = 0; $i < $length; $i++) {
            $uuid .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $uuid;
    }
    function getNamaBulan($angkaBulan) {
        // Array dengan nama-nama bulan
        $namaBulan = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember'
        ];
    
        // Mengembalikan nama bulan berdasarkan angka
        return $namaBulan[$angkaBulan] ?? 'Bulan tidak valid';
    }
    function pembulatan_nilai($nilai){
        $nilai = (float) $nilai;
        $nilai = ($nilai == floor($nilai)) ? (int)$nilai : $nilai;
        return $nilai;
    }

    //Helper untuk menyimpan satu baris jurnal menggunakan prepared statement
    function InsertJurnalTransaksi($Conn, $kategori, $uuid, $id_transaksi_jual_beli, $tanggal, $kode_perkiraan, $nama_perkiraan, $d_k, $nilai){
        $stmt = $Conn->prepare("INSERT INTO jurnal (
            kategori,
            uuid,
            id_transaksi_jual_beli,
            tanggal,
            kode_perkiraan,
            nama_perkiraan,
            d_k,
            nilai
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt === false) {
            return false;
        }
        $nilai_float = (float)$nilai;
        $stmt->bind_param("sssssssd", $kategori, $uuid, $id_transaksi_jual_beli, $tanggal, $kode_perkiraan, $nama_perkiraan, $d_k, $nilai_float);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    //Fungsi Untuk Melakukan Auto Jurnal Transaksi Jual Beli
    //$Conn : Variabel Koneksi
    //$kategori : Kategori Transaksi (Penjuelan, Retur Penjualan, Pembelian dan Retur Ppembelian)
    function AutoJurnalJualBeli($Conn, $kategori, $tanggal, $id_transaksi_jual_beli, $tagihan, $pembayaran, $status){
        //Routing Berdasarkan Kategori
        if($kategori=="Penjualan" || $kategori=="Retur Penjualan"){
            
            //Tetapkan Kategori Auto Jurnal Yang Digunakan
            $kategori_auto_jurnal="Penjualan";

        }else{

            //Tetapkan Kategori Auto Jurnal Yang Digunakan
            $kategori_auto_jurnal="Pembelian";
        }

        //Buka Setting Auto Jurnal
        $Qry = $Conn->prepare("SELECT * FROM setting_autojurnal_jual_beli WHERE kategori = ?");
        if ($Qry === false) {
            $validasi_auto_jurnal="Query Preparation Failed: " . $Conn->error;
        }else{
            
            // Bind parameter
            $Qry->bind_param("s", $kategori_auto_jurnal);
            
            // Eksekusi query
            if (!$Qry->execute()) {
                $validasi_auto_jurnal="Query Execution Failed: " . $Qry->error;
            }else{
                
                // Mengambil hasil
                $Result = $Qry->get_result();
                $Data = $Result->fetch_assoc();
            
                // Menutup statement
                $Qry->close();
            
                // Mengembalikan hasil
                if (empty($Data['id_autojurnal_jual_beli'])) {
                    //Apabiila Tidak Ada Auto Jurnal Maka Success
                    $validasi_auto_jurnal="Success";
                } else {
                    //Buat Variabel
                    $id_autojurnal_jual_beli=$Data['id_autojurnal_jual_beli'];
                    $akun_debet =$Data['debet'];
                    $akun_kredit =$Data['kredit'];
                    $akun_hpp =$Data['hpp'];
                    $akun_persediaan =$Data['persediaan'];
                    $akun_utang_piutang =$Data['utang_piutang'];

                    //Buka Akun Debet
                    $id_akun_debet=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_debet, 'id_perkiraan');
                    $kode_akun_debet=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_debet, 'kode');
                    $nama_akun_debet=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_debet, 'nama');

                    //Buka Akun Kredit
                    $id_akun_kredit=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_kredit, 'id_perkiraan');
                    $kode_akun_kredit=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_kredit, 'kode');
                    $nama_akun_kredit=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_kredit, 'nama');

                    //Buka Akun Utang Piutang
                    $id_akun_utang_piutang=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_utang_piutang, 'id_perkiraan');
                    $kode_akun_utang_piutang=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_utang_piutang, 'kode');
                    $nama_akun_utang_piutang=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_utang_piutang, 'nama');

                    //Atur Susunan Variabel Berdasarkan kategori transaksi Retur Penjualan dan Retur Pembelian
                    if($kategori=="Retur Penjualan" || $kategori=="Retur Pembelian"){

                        // Retur Penjualan dan Retur Pembelian Cash
                        if($status=="Lunas"){
                            $kode_perkiraan_1=$kode_akun_kredit;
                            $nama_perkiraan_1=$nama_akun_kredit;
                            $nilai_1=$tagihan;
    
                            $kode_perkiraan_2=$kode_akun_debet;
                            $nama_perkiraan_2=$nama_akun_debet;
                            $nilai_2=$tagihan;

                            $kode_perkiraan_3="";
                            $nama_perkiraan_3="";
                            $nilai_3=0;
                        }else{
                            // Retur Penjualan dan Retur Pembelian Kredit
                            $kode_perkiraan_1=$kode_akun_kredit;
                            $nama_perkiraan_1=$nama_akun_kredit;
                            $nilai_1=$tagihan;
    
                            $kode_perkiraan_2=$kode_akun_debet;
                            $nama_perkiraan_2=$nama_akun_debet;
                            $nilai_2=$tagihan;

                            $kode_perkiraan_3=$kode_akun_utang_piutang;
                            $nama_perkiraan_3=$nama_akun_utang_piutang;
                            $nilai_3=$tagihan-$pembayaran;
                        }
                    }else{
                        //Penjualan dan Pembelian Cash
                        if($status=="Lunas"){
                            $kode_perkiraan_1=$kode_akun_debet;
                            $nama_perkiraan_1=$nama_akun_debet;
                            $nilai_1=$tagihan;
    
                            $kode_perkiraan_2=$kode_akun_kredit;
                            $nama_perkiraan_2=$nama_akun_kredit;
                            $nilai_2=$tagihan;

                            $kode_perkiraan_3="";
                            $nama_perkiraan_3="";
                            $nilai_3=0;
                        }else{
                            // Penjualan dan Pembelian Pembelian Kredit
                            $kode_perkiraan_1=$kode_akun_debet;
                            $nama_perkiraan_1=$nama_akun_debet;
                            $nilai_1=0;
    
                            $kode_perkiraan_2=$kode_akun_kredit;
                            $nama_perkiraan_2=$nama_akun_kredit;
                            $nilai_2=$tagihan;

                            $kode_perkiraan_3=$kode_akun_utang_piutang;
                            $nama_perkiraan_3=$nama_akun_utang_piutang;
                            $nilai_3=$tagihan-$pembayaran;
                        }
                    }

                    //Simpan Jurnal Ke 1
                    $Input1=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_perkiraan_1, $nama_perkiraan_1, 'D', $nilai_1);
                    if($Input1){
                        //Simpan Jurnal Ke 2
                        $Input2=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_perkiraan_2, $nama_perkiraan_2, 'K', $nilai_2);
                        if($Input2){

                            //Jika Status Kredit Maka Input Jurnal Ke 3
                            if($status=="Kredit"){

                                //Simpan Jurnal Ke 3
                                $Input3=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_perkiraan_3, $nama_perkiraan_3, 'D', $nilai_3);
                                if($Input3){
                                    $validasi_auto_jurnal="Success";
                                }else{
                                    $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Jurnal Ke 3 $nilai_3";
                                }
                            }else{
                                $validasi_auto_jurnal="Success";
                            }
                        }else{
                            $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Jurnal Ke 2";
                        }
                    }else{
                        $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Jurnal Ke 1 ($kategori, $id_transaksi_jual_beli, $tanggal, $kode_perkiraan_1, $nama_perkiraan_1, $nilai_1)";
                    }
                }
            }
        }
        return $validasi_auto_jurnal;
    }

    //Fungsi Auto Jurnal Khusus Untuk Penjualan
    function AutoJurnalPenjualan($Conn, $kategori, $tanggal, $id_transaksi_jual_beli, $tagihan, $pembayaran, $total_hpp, $status){

        //Buka Setting Auto Jurnal
        $kategori_auto_jurnal="Penjualan";
        $Qry = $Conn->prepare("SELECT * FROM setting_autojurnal_jual_beli WHERE kategori = ?");
        if ($Qry === false) {
            $validasi_auto_jurnal="Query Preparation Failed: " . $Conn->error;
        }else{
            
            // Bind parameter
            $Qry->bind_param("s", $kategori_auto_jurnal);
            
            // Eksekusi query
            if (!$Qry->execute()) {
                $validasi_auto_jurnal="Query Execution Failed: " . $Qry->error;
            }else{
                
                // Mengambil hasil
                $Result = $Qry->get_result();
                $Data = $Result->fetch_assoc();
            
                // Menutup statement
                $Qry->close();
            
                // Mengembalikan hasil
                if (empty($Data['id_autojurnal_jual_beli'])) {
                    //Apabiila Tidak Ada Auto Jurnal Maka Success
                    $validasi_auto_jurnal="Success";
                } else {
                    //Buat Variabel
                    $id_autojurnal_jual_beli=$Data['id_autojurnal_jual_beli'];
                    $akun_debet =$Data['debet'];
                    $akun_kredit =$Data['kredit'];
                    $akun_hpp =$Data['hpp'];
                    $akun_persediaan =$Data['persediaan'];
                    $akun_utang_piutang =$Data['utang_piutang'];

                    //Buka Akun Debet
                    $id_akun_debet=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_debet, 'id_perkiraan');
                    $kode_akun_debet=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_debet, 'kode');
                    $nama_akun_debet=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_debet, 'nama');

                    //Buka Akun Kredit
                    $id_akun_kredit=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_kredit, 'id_perkiraan');
                    $kode_akun_kredit=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_kredit, 'kode');
                    $nama_akun_kredit=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_kredit, 'nama');

                    //Buka Akun HPP
                    $id_akun_hpp=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_hpp, 'id_perkiraan');
                    $kode_akun_hpp=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_hpp, 'kode');
                    $nama_akun_hpp=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_hpp, 'nama');

                    //Buka Akun HPP
                    $id_akun_persediaan=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_persediaan, 'id_perkiraan');
                    $kode_akun_persediaan=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_persediaan, 'kode');
                    $nama_akun_persediaan=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_persediaan, 'nama');

                    //Buka Akun Utang Piutang
                    $id_akun_utang_piutang=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_utang_piutang, 'id_perkiraan');
                    $kode_akun_utang_piutang=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_utang_piutang, 'kode');
                    $nama_akun_utang_piutang=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_utang_piutang, 'nama');

                    //Atur Berdasarkan Status Transaksi
                    if($status=="Lunas"){
                        //Apabila Status Transaksi Lunas

                        //Entry Akun Kas
                        $Input1=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_debet, $nama_akun_debet, 'D', $tagihan);
                        if($Input1){

                            //Entry Akun Pendapatan Penjualan
                            $Input2=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_kredit, $nama_akun_kredit, 'K', $tagihan);
                            if($Input2){

                                //Entry Akun HPP
                                $Input3=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_hpp, $nama_akun_hpp, 'D', $total_hpp);
                                if($Input3){
                                    
                                    //Entry Akun persediaan Barang
                                    $Input4=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_persediaan, $nama_akun_persediaan, 'K', $total_hpp);
                                    if($Input4){
                                        $validasi_auto_jurnal="Success";
                                    }else{
                                        $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Akun Persediaan";
                                    }
                                }else{
                                    $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Akun HPP";
                                }
                            }else{
                                $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Akun Pendapatan Penjualan";
                            }
                        }else{
                            $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Kas";
                        }
                        
                    }else{
                       //Apabila Status Transaksi Piutang
                       $nominal_piutang=$tagihan-$pembayaran;

                       //Entry Akun Kas
                        $Input1=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_debet, $nama_akun_debet, 'D', $pembayaran);
                        if($Input1){

                            //Entry Akun Pendapatan Penjualan
                            $Input2=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_kredit, $nama_akun_kredit, 'K', $tagihan);
                            if($Input2){

                                //Entry Akun HPP
                                $Input3=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_hpp, $nama_akun_hpp, 'D', $total_hpp);
                                if($Input3){
                                    
                                    //Entry Akun persediaan Barang
                                    $Input4=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_persediaan, $nama_akun_persediaan, 'K', $total_hpp);
                                    if($Input4){
                                        
                                        //Entry Akun Piutang
                                        $Input5=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_utang_piutang, $nama_akun_utang_piutang, 'D', $nominal_piutang);
                                        if($Input5){
                                            $validasi_auto_jurnal="Success";
                                        }else{
                                            $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Akun Piutang";
                                        }
                                    }else{
                                        $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Akun Persediaan";
                                    }
                                }else{
                                    $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Akun HPP";
                                }
                            }else{
                                $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Akun Pendapatan Penjualan";
                            }
                        }else{
                            $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Kas";
                        }
                    }
                }
            }
        }
        return $validasi_auto_jurnal;
    }

    //Auto Jurnal Untuk Retur Penjualan
    function AutoJurnalReturPenjualan($Conn, $kategori, $tanggal, $id_transaksi_jual_beli, $tagihan, $pembayaran, $total_hpp, $status){

        //Buka Setting Auto Jurnal
        $kategori_auto_jurnal="Penjualan";
        $Qry = $Conn->prepare("SELECT * FROM setting_autojurnal_jual_beli WHERE kategori = ?");
        if ($Qry === false) {
            $validasi_auto_jurnal="Query Preparation Failed: " . $Conn->error;
        }else{
            
            // Bind parameter
            $Qry->bind_param("s", $kategori_auto_jurnal);
            
            // Eksekusi query
            if (!$Qry->execute()) {
                $validasi_auto_jurnal="Query Execution Failed: " . $Qry->error;
            }else{
                
                // Mengambil hasil
                $Result = $Qry->get_result();
                $Data = $Result->fetch_assoc();
            
                // Menutup statement
                $Qry->close();
            
                // Mengembalikan hasil
                if (empty($Data['id_autojurnal_jual_beli'])) {
                    //Apabiila Tidak Ada Auto Jurnal Maka Success
                    $validasi_auto_jurnal="Success";
                } else {
                    //Buat Variabel
                    $id_autojurnal_jual_beli=$Data['id_autojurnal_jual_beli'];
                    $akun_debet =$Data['debet'];
                    $akun_kredit =$Data['kredit'];
                    $akun_hpp =$Data['hpp'];
                    $akun_persediaan =$Data['persediaan'];
                    $akun_utang_piutang =$Data['utang_piutang'];

                    //Buka Akun Debet
                    $id_akun_debet=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_debet, 'id_perkiraan');
                    $kode_akun_debet=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_debet, 'kode');
                    $nama_akun_debet=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_debet, 'nama');

                    //Buka Akun Kredit
                    $id_akun_kredit=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_kredit, 'id_perkiraan');
                    $kode_akun_kredit=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_kredit, 'kode');
                    $nama_akun_kredit=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_kredit, 'nama');

                    //Buka Akun HPP
                    $id_akun_hpp=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_hpp, 'id_perkiraan');
                    $kode_akun_hpp=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_hpp, 'kode');
                    $nama_akun_hpp=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_hpp, 'nama');

                    //Buka Akun HPP
                    $id_akun_persediaan=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_persediaan, 'id_perkiraan');
                    $kode_akun_persediaan=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_persediaan, 'kode');
                    $nama_akun_persediaan=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_persediaan, 'nama');

                    //Buka Akun Utang Piutang
                    $id_akun_utang_piutang=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_utang_piutang, 'id_perkiraan');
                    $kode_akun_utang_piutang=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_utang_piutang, 'kode');
                    $nama_akun_utang_piutang=GetDetailData($Conn, 'akun_perkiraan', 'id_perkiraan', $akun_utang_piutang, 'nama');

                    //Atur Berdasarkan Status Transaksi
                    if($status=="Lunas"){
                        //Apabila Status Transaksi Lunas

                        //Entry Akun Kas
                        $Input1=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_debet, $nama_akun_debet, 'K', $tagihan);
                        if($Input1){

                            //Entry Akun Pendapatan Penjualan
                            $Input2=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_kredit, $nama_akun_kredit, 'D', $tagihan);
                            if($Input2){

                                //Entry Akun HPP
                                $Input3=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_hpp, $nama_akun_hpp, 'K', $total_hpp);
                                if($Input3){
                                    
                                    //Entry Akun persediaan Barang
                                    $Input4=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_persediaan, $nama_akun_persediaan, 'D', $total_hpp);
                                    if($Input4){
                                        $validasi_auto_jurnal="Success";
                                    }else{
                                        $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Akun Persediaan";
                                    }
                                }else{
                                    $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Akun HPP";
                                }
                            }else{
                                $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Akun Pendapatan Penjualan";
                            }
                        }else{
                            $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Kas";
                        }
                        
                    }else{
                       //Apabila Status Transaksi Piutang
                       $nominal_piutang=$tagihan-$pembayaran;

                       //Entry Akun Kas
                        $Input1=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_debet, $nama_akun_debet, 'K', $pembayaran);
                        if($Input1){

                            //Entry Akun Pendapatan Penjualan
                            $Input2=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_kredit, $nama_akun_kredit, 'D', $tagihan);
                            if($Input2){

                                //Entry Akun HPP
                                $Input3=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_hpp, $nama_akun_hpp, 'K', $total_hpp);
                                if($Input3){
                                    
                                    //Entry Akun persediaan Barang
                                    $Input4=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_persediaan, $nama_akun_persediaan, 'D', $total_hpp);
                                    if($Input4){
                                        
                                        //Entry Akun Piutang
                                        $Input5=InsertJurnalTransaksi($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_jual_beli, $tanggal, $kode_akun_utang_piutang, $nama_akun_utang_piutang, 'K', $nominal_piutang);
                                        if($Input5){
                                            $validasi_auto_jurnal="Success";
                                        }else{
                                            $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Akun Piutang";
                                        }
                                    }else{
                                        $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Akun Persediaan";
                                    }
                                }else{
                                    $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Akun HPP";
                                }
                            }else{
                                $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Akun Pendapatan Penjualan";
                            }
                        }else{
                            $validasi_auto_jurnal="Terjadi Kesalahan Pada Saat Menyimpan Auto Jurnal Kas";
                        }
                    }
                }
            }
        }
        return $validasi_auto_jurnal;
    }

    //Untuk Mendapatkan Pengaturan Auto Jurnal SHU
    function getAutoJurnalSHU($Conn, $komponen) {
        $result = [
            'id_setting_autojurnal_shu' => "",
            'id_perkiraan_debet' => "",
            'id_perkiraan_kredit' => ""
        ];
        try {
            $query = "SELECT id_setting_autojurnal_shu, id_perkiraan_debet, id_perkiraan_kredit FROM setting_autojurnal_shu WHERE komponen = ?";
            if ($stmt = $Conn->prepare($query)) {
                $stmt->bind_param("s", $komponen);
                $stmt->execute();
                $stmt->bind_result($id_setting_autojurnal_shu, $id_perkiraan_debet, $id_perkiraan_kredit);
                if ($stmt->fetch()) {
                    $result = [
                        'id_setting_autojurnal_shu' => $id_setting_autojurnal_shu,
                        'id_perkiraan_debet' => $id_perkiraan_debet,
                        'id_perkiraan_kredit' => $id_perkiraan_kredit
                    ];
                }
                $stmt->close();
            }
        } catch (Throwable $e) {
            // Tabel setting_autojurnal_shu tidak tersedia pada mode butik
        }
        return $result;
    }

    //Fungsi Untuk Insert Journal Satu-persatu
    function InsertParsialJournal($Conn, $kategori, $uuid, $index_colum, $tanggal, $id_akun, $d_k, $nilai) {
        // Validasi input dasar
        if (!is_numeric($nilai)) {
            return "Nilai harus berupa angka";
        }

        // 1. Verifikasi akun perkiraan ada
        $Qry = $Conn->prepare("SELECT id_perkiraan, kode, nama FROM akun_perkiraan WHERE id_perkiraan = ?");
        if ($Qry === false) {
            return "Error persiapan query akun: " . $Conn->error;
        }
        
        $Qry->bind_param("i", $id_akun);
        
        if (!$Qry->execute()) {
            $error = $Conn->error;
            $Qry->close();
            return "Error eksekusi query akun: $error";
        }
        
        $Result = $Qry->get_result();
        $Data = $Result->fetch_assoc();
        $Qry->close();
        $Result->close();
        
        if (empty($Data['id_perkiraan'])) {
            return "Akun perkiraan tidak ditemukan";
        }

        // Validasi nama kolom dinamis
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $index_colum)) {
            return "Nama kolom tidak valid";
        }

        // 2. Persiapkan query INSERT untuk jurnal
        // $index_colum adalah nama kolom dinamis (mis: id_transaksi) yang akan diisi dengan $uuid
        $query = "INSERT INTO jurnal (
            kategori,
            uuid,
            `$index_colum`,
            tanggal,
            kode_perkiraan,
            nama_perkiraan,
            d_k,
            nilai
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?
        )";

        $stmt = $Conn->prepare($query);
        if ($stmt === false) {
            return "Error persiapan query jurnal: " . $Conn->error;
        }

        // Bind parameter:
        // 1. kategori
        // 2. uuid
        // 3. uuid (untuk nilai kolom dinamis $index_colum)
        // 4. tanggal
        // 5. kode_akun
        // 6. nama_akun
        // 7. d_k
        // 8. nilai
        $stmt->bind_param(
            "sssssssd",  
            $kategori,
            $uuid,
            $uuid,
            $tanggal,
            $Data['kode'],
            $Data['nama'],
            $d_k,
            $nilai
        );

        $success = $stmt->execute();
        $error = $success ? "" : $Conn->error;
        $stmt->close();
        
        return $success ? "Success" : "Gagal menyimpan jurnal: $error";
    }

    //Fungsi Untuk Insert Journal Satu-persatu
    function InsertParsialJournalPembayaran($Conn, $kategori, $id_transaksi_jual_beli, $id_transaksi_pembayaran, $tanggal, $id_akun, $d_k, $nilai) {
        // Validasi input dasar
        if (!is_numeric($nilai)) {
            return "Nilai harus berupa angka";
        }

        // 1. Verifikasi akun perkiraan ada
        $Qry = $Conn->prepare("SELECT id_perkiraan, kode, nama FROM akun_perkiraan WHERE id_perkiraan = ?");
        if ($Qry === false) {
            return "Error persiapan query akun: " . $Conn->error;
        }
        
        $Qry->bind_param("i", $id_akun);
        
        if (!$Qry->execute()) {
            $error = $Conn->error;
            $Qry->close();
            return "Error eksekusi query akun: $error";
        }
        
        $Result = $Qry->get_result();
        $Data = $Result->fetch_assoc();
        $Qry->close();
        $Result->close();
        
        if (empty($Data['id_perkiraan'])) {
            return "Akun perkiraan tidak ditemukan";
        }

        // 2. Persiapkan query INSERT untuk jurnal
        // $index_colum adalah nama kolom dinamis (mis: id_transaksi) yang akan diisi dengan $uuid
        $query = "INSERT INTO jurnal (
            kategori,
            uuid,
            id_transaksi_jual_beli,
            id_transaksi_pembayaran,
            tanggal,
            kode_perkiraan,
            nama_perkiraan,
            d_k,
            nilai
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?
        )";

        $stmt = $Conn->prepare($query);
        if ($stmt === false) {
            return "Error persiapan query jurnal: " . $Conn->error;
        }

        // Bind parameter:
        $stmt->bind_param(
            "ssssssssd",  
            $kategori,
            $id_transaksi_jual_beli,
            $id_transaksi_jual_beli,
            $id_transaksi_pembayaran,
            $tanggal,
            $Data['kode'],
            $Data['nama'],
            $d_k,
            $nilai
        );

        $success = $stmt->execute();
        $error = $success ? "" : $Conn->error;
        $stmt->close();
        
        return $success ? "Success" : "Gagal menyimpan jurnal: $error";
    }
?>