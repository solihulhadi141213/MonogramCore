<?php
    // Validasi izin lalu tampilkan detail kode batch
    $KodeIzin = 'Detail Kode Batch';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiKodeBatch.php";
    $DataBatch  = AmbilDataWajib($Conn, 'barang_bacth', 'id_barang_bacth', 'Kode batch');
    $DataBarang = AmbilBaris($Conn, 'barang', 'id_barang', (string)$DataBatch['id_barang']);
    include "_RingkasanKodeBatch.php";

    // Ingatkan jika total batch terdaftar tidak sesuai dengan stok
    $peringatan = PeringatanStokBatch($Conn, (int)$DataBatch['id_barang']);
    if ($peringatan !== '') {
        echo '<div class="alert alert-warning mb-0"><small>' . Esc($peringatan) . '</small></div>';
    }
?>
