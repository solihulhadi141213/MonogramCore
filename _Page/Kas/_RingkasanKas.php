<?php
    // Berkas pendukung: ringkasan kas untuk modal detail dan konfirmasi hapus.
    // Nomor rekening disensor kecuali pemanggil mengisi $RekeningLengkap = true.
    if (empty($DataKas)) {
        http_response_code(404);
        exit;
    }
    include_once __DIR__ . "/_FungsiKas.php";
    $Isi = fn($nilai) => trim((string)$nilai) === '' ? '-' : Esc($nilai);
    BarisDetail('Nama Kas', $Isi($DataKas['nama_kas']));
    BarisDetail('Nama Bank', $Isi($DataKas['rekening_bank']));
    BarisDetail('Nomor Rekening', !empty($RekeningLengkap) ? $Isi($DataKas['rekening_no']) : Esc(SensorNomor($DataKas['rekening_no'])));
    BarisDetail('Atas Nama Rekening', $Isi($DataKas['rekening_an']));
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Saldo Kas') === 'Ada') {
        BarisDetail('Jumlah', TampilJumlahKas(JumlahKas($Conn, (int)$DataKas['id_kas'])));
    }
?>
