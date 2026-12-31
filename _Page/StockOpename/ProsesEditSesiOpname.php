<?php
    // Validasi sesi, izin, token CSRF, dan input
    $KodeIzin  = 'Edit Stok Opname';
    $WajibCsrf = true;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    $DataSesi = AmbilSesiWajib($Conn);
    WajibSesiBerjalan($DataSesi);
    $tanggal = BacaTanggal($_POST['tanggal'] ?? null);
    if ($tanggal === null) {
        PesanGagal('Tanggal wajib diisi dengan benar.');
    }
    $status = $_POST['status'] ?? '';
    if ($status !== '0' && $status !== '1') {
        PesanGagal('Status sesi tidak valid.');
    }
    SimpanSesi($Conn, $SessionIdAkses, (int)$DataSesi['id_stok_opename'], $tanggal, (int)$status);
    PesanBerhasil('NotifikasiEditSesiOpname');
?>
