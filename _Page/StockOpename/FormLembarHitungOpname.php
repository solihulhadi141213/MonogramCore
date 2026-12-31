<?php
    // Validasi izin lalu tampilkan pilihan barang pada lembar hitung
    $KodeIzin = 'Export Stok Opname';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    $DataSesi = AmbilSesiWajib($Conn);
    WajibSesiBerjalan($DataSesi);
    $belum = JumlahBelumDihitung($Conn, $DataSesi['id_stok_opename']);
    echo '<input type="hidden" name="id_stok_opename" value="' . (int)$DataSesi['id_stok_opename'] . '">';
    BarisDetail('Tanggal', TampilTanggal($DataSesi['tanggal']));
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="KondisiLembarHitung">Barang Yang Dicetak</label>
        <select class="form-control" name="kondisi" id="KondisiLembarHitung" required>
            <option value="belum">Belum Dihitung (<?php echo FormatAngka($belum); ?> barang)</option>
            <option value="semua">Semua Barang (<?php echo FormatAngka($belum + $DataSesi['jumlah_item']); ?> barang)</option>
        </select>
        <small>Stok sistem tidak dicantumkan agar petugas menghitung barang secara langsung</small>
    </div>
</div>
