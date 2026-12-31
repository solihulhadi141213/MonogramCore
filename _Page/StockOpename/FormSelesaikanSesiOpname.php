<?php
    // Validasi izin lalu tampilkan ringkasan hitungan sebelum sesi dikunci
    $KodeIzin = 'Selesaikan Stok Opname';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    $DataSesi = AmbilSesiWajib($Conn);
    WajibSesiBerjalan($DataSesi);
    if ((int)$DataSesi['jumlah_item'] === 0) {
        PesanGagal('Belum ada barang yang dihitung pada sesi ini, sehingga sesi belum dapat diselesaikan.');
    }
    $belum = JumlahBelumDihitung($Conn, $DataSesi['id_stok_opename']);
    echo '<input type="hidden" name="id_stok_opename" value="' . (int)$DataSesi['id_stok_opename'] . '">';
    BarisDetail('Tanggal', TampilTanggal($DataSesi['tanggal']));
    BarisDetail('Sudah Dihitung', FormatAngka($DataSesi['jumlah_item']) . ' barang');
    BarisDetail('Belum Dihitung', FormatAngka($belum) . ' barang');

    // Nilai selisih berasal dari harga pokok sehingga memerlukan izin khusus
    if (IjinAksesSaya($Conn, $SessionIdAkses, 'Lihat Harga Pokok') === 'Ada') {
        BarisDetail('Kelebihan', LabelSelisihRupiah($DataSesi['kelebihan']));
        BarisDetail('Kekurangan', LabelSelisihRupiah($DataSesi['kekurangan']));
    }
?>
<div class="alert alert-warning text-center mt-3">
    <b>Penting!</b><br>
    <?php if ($belum > 0) { ?>
        Stok <b><?php echo FormatAngka($belum); ?> barang</b> yang belum dihitung tidak berubah.<br>
    <?php } ?>
    Sesi yang sudah selesai terkunci dan tidak dapat diubah lagi.<br>
    Apakah anda yakin akan menyelesaikan sesi stok opname tersebut?
</div>
