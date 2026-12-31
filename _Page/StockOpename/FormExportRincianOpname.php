<?php
    // Validasi izin lalu tampilkan ringkasan rincian yang akan diekspor
    $KodeIzin = 'Export Stok Opname';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    $DataSesi = AmbilSesiWajib($Conn);
    if ((int)$DataSesi['jumlah_item'] === 0) {
        PesanGagal('Belum ada barang yang dihitung pada sesi ini.');
    }
    echo '<input type="hidden" name="id_stok_opename" value="' . (int)$DataSesi['id_stok_opename'] . '">';
    include "_RingkasanSesiOpname.php";
    BarisDetail('Format', 'Excel (.xlsx)');
?>
