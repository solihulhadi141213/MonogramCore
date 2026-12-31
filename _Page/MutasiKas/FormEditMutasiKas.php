<?php
    // Validasi izin lalu tampilkan form edit mutasi atau saldo awal
    $KodeIzin = 'Edit Mutasi Kas';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiMutasiKas.php";
    $DataMutasi = AmbilMutasiWajib($Conn);
    WajibIjinSaldoAwal($Conn, $SessionIdAkses, $DataMutasi);

    // Persetujuan diisi MutasiKas.js jika pengguna menyetujui kas menjadi minus
    echo '<input type="hidden" name="id_transaksi" value="' . (int)$DataMutasi['id_transaksi'] . '">';
    echo '<input type="hidden" name="versi" value="' . VersiMutasi($DataMutasi) . '">';
    echo '<input type="hidden" name="persetujuan" value="">';
    BarisDetail('Kode', Esc($DataMutasi['kode_transaksi']));
    include "_FieldMutasiKas.php";
?>
