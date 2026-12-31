<?php
    // Tampilkan rekening dan jumlah kas yang dipilih pada form mutasi
    $KodeIzin = null;
    include "../Akses/_ValidasiRequest.php";
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Tambah Mutasi Kas') !== 'Ada' && IjinAksesSaya($Conn, $SessionIdAkses, 'Edit Mutasi Kas') !== 'Ada') {
        http_response_code(403);
        PesanGagal('Maaf, anda tidak memiliki izin melakukan proses ini.');
    }
    include "_FungsiMutasiKas.php";
    $DataKas  = AmbilDataWajib($Conn, 'kas', 'id_kas', 'Data kas');
    $rekening = trim((string)$DataKas['rekening_no']) === '' ? 'Tanpa rekening' : trim($DataKas['rekening_bank'] . ' ' . SensorNomor($DataKas['rekening_no']));
    echo '<small class="text-muted">' . Esc($rekening) . ' - Jumlah kas: <b>' . TampilJumlahKas(JumlahKas($Conn, (int)$DataKas['id_kas'])) . '</b></small>';
?>
