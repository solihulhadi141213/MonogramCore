<?php
    // Validasi izin lalu tampilkan ringkasan mutasi yang akan dihapus
    $KodeIzin = 'Hapus Mutasi Kas';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiMutasiKas.php";
    $DataMutasi = AmbilMutasiWajib($Conn);
    WajibIjinSaldoAwal($Conn, $SessionIdAkses, $DataMutasi);
    $id_transaksi = (int)$DataMutasi['id_transaksi'];
    echo '<input type="hidden" name="id_transaksi" value="' . $id_transaksi . '">';
    echo '<input type="hidden" name="versi" value="' . VersiMutasi($DataMutasi) . '">';
    BarisDetail('Kode', Esc($DataMutasi['kode_transaksi']));
    BarisDetail('Kategori', Esc($DataMutasi['kategori_transaksi']));
    BarisDetail('Tanggal', Esc(UtcKeLokal($DataMutasi['datetime_transaksi'], 'd/m/Y H:i T')));
    BarisDetail('Nominal', TampilJumlahKas($DataMutasi['jumlah']));
    BarisDetail('Biaya Transfer', TampilJumlahKas($DataMutasi['biaya']));

    // Tampilkan jumlah setiap kas setelah mutasi dihapus dan tandai yang menjadi minus
    echo '<hr><h6 class="mb-3"><b>Jumlah Kas Setelah Dihapus</b></h6>';
    $AdaMinus = false;
    foreach (['asal', 'tujuan'] as $jenis) {
        if (!empty($DataMutasi['id_kas_' . $jenis])) {
            $jumlah   = JumlahKasSesudah($Conn, (int)$DataMutasi['id_kas_' . $jenis], $id_transaksi);
            $AdaMinus = $AdaMinus || $jumlah < 0;
            BarisDetail($DataMutasi['nama_kas_' . $jenis], TampilJumlahKas($jumlah) . ($jumlah < 0 ? ' <span class="badge bg-danger">Minus</span>' : ''));
        }
    }
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    <?php if ($AdaMinus) { ?>
        Menghapus data ini membuat jumlah kas menjadi minus.<br>
    <?php } ?>
    Catatan kas dan pembayarannya ikut terhapus dan tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus data tersebut?
</div>
