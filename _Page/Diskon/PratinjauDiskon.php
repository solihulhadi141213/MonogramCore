<?php
    // Menampilkan harga setelah diskon pada form sebelum data disimpan
    $KodeIzin = null;
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiDiskon.php";

    // Cukup memiliki izin menambah atau mengedit diskon
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Tambah Diskon') !== 'Ada' && IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Diskon') !== 'Ada') {
        http_response_code(403);
        PesanGagal('Maaf, anda tidak memiliki izin melakukan proses ini.');
    }

    // Pratinjau dikosongkan selama barang atau persennya belum lengkap
    $persen = BacaPersenDiskon($_POST['diskon'] ?? null);
    if ($persen === null || empty($_POST['id_barang'])) {
        exit;
    }
    TampilHargaDiskon($Conn, (int)AmbilDataWajib($Conn, 'barang', 'id_barang', 'Barang')['id_barang'], $persen);
?>
