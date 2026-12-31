<?php
    // Mencari barang dari kode hasil scan; hasilnya id_rincian untuk membuka form hasil hitung
    $KodeIzin = 'Edit Stok Opname';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    $DataSesi = AmbilSesiWajib($Conn);
    WajibSesiBerjalan($DataSesi);
    $kode = is_string($_POST['kode_barang'] ?? null) ? trim($_POST['kode_barang']) : '';
    if ($kode === '') {
        PesanGagal('Kode barang tidak boleh kosong.');
    }
    $barang = JalankanQuery($Conn, "SELECT id_barang FROM barang WHERE kode_barang = ? LIMIT 1", [$kode])->fetch_assoc();
    if (empty($barang)) {
        PesanGagal('Barang dengan kode ' . mb_substr($kode, 0, 50) . ' tidak ditemukan.');
    }
    echo (int)$DataSesi['id_stok_opename'] . '-' . (int)$barang['id_barang'];
?>
