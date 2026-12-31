<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Tambah Diskon';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiDiskon.php";
    $id_barang = (int)AmbilDataWajib($Conn, 'barang', 'id_barang', 'Barang')['id_barang'];
    include "_InputDiskon.php";

    // Simpan data lalu catat log
    try {
        $bertumpuk = SimpanDiskon($Conn, 0, [$id_barang], $persen, $member, $datetime_start, $datetime_end);
    } catch (Throwable $e) {
        PesanErrorServer('Tambah diskon', $e);
    }
    if ($bertumpuk) {
        PesanGagal('Periode tersebut bertumpuk dengan diskon lain untuk barang dan sasaran yang sama.');
    }
    addLog($Conn, $SessionIdAkses, WaktuUtc(), 'Diskon', 'Input Diskon');
    PesanBerhasil('NotifikasiTambahDiskon');
?>
