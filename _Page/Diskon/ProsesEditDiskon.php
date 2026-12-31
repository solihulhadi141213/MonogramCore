<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Edit Diskon';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiDiskon.php";
    $id_barang_diskon = (int)AmbilDataWajib($Conn, 'barang_diskon', 'id_barang_diskon', 'Diskon')['id_barang_diskon'];
    $id_barang = (int)AmbilDataWajib($Conn, 'barang', 'id_barang', 'Barang')['id_barang'];
    include "_InputDiskon.php";

    // Simpan data lalu catat log
    try {
        $bertumpuk = SimpanDiskon($Conn, $id_barang_diskon, [$id_barang], $persen, $member, $datetime_start, $datetime_end);
    } catch (Throwable $e) {
        PesanErrorServer('Edit diskon', $e);
    }
    if ($bertumpuk) {
        PesanGagal('Periode tersebut bertumpuk dengan diskon lain untuk barang dan sasaran yang sama.');
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Diskon', 'Edit Diskon');
    PesanBerhasil('NotifikasiEditDiskon');
?>
