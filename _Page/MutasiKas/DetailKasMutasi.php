<?php
    // Tampilkan rekening dan jumlah kas yang dipilih pada form mutasi
    $KodeIzin = null;
    include "../Akses/_ValidasiRequest.php";
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Tambah Mutasi Kas') !== 'Ada' && IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Mutasi Kas') !== 'Ada') {
        http_response_code(403);
        PesanGagal('Maaf, anda tidak memiliki izin melakukan proses ini.');
    }
    include "_FungsiMutasiKas.php";
    $DataKas = AmbilDataWajib($Conn, 'kas', 'id_kas', 'Data kas');
    echo DetailKas($Conn, $DataKas, is_string($_POST['id_transaksi'] ?? null) ? (int)$_POST['id_transaksi'] : 0);
?>
