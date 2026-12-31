<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Edit Diskon';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiDiskon.php";
    $id_barang_diskon = (int)AmbilDataWajib($Conn, 'barang_diskon', 'id_barang_diskon', 'Diskon')['id_barang_diskon'];
    include "_InputDiskon.php";

    // Simpan data lalu catat log
    try {
        $tersimpan = SimpanDiskon($Conn, $id_barang_diskon, $id_barang, $persen, $member, $datetime_start, $datetime_end);
    } catch (Throwable $e) {
        PesanErrorServer('Edit diskon', $e);
    }
    if (!$tersimpan) {
        PesanGagal('Periode tersebut bertumpuk dengan diskon lain untuk barang dan sasaran yang sama.');
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Diskon', 'Edit Diskon');
    PesanBerhasil('NotifikasiEditDiskon');
?>
