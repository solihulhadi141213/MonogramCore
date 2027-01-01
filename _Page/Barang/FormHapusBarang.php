<?php
    // Validasi izin lalu tampilkan ringkasan barang dan data yang ikut terhapus
    $KodeIzin = 'Hapus Barang';
    include "../Akses/_ValidasiRequest.php";
    include "_FungsiBarang.php";
    include "../Riwayat/_PeringatanHapus.php";
    $DataBarang = AmbilDataWajib($Conn, 'barang', 'id_barang', 'Barang');
    echo '<input type="hidden" name="id_barang" value="' . (int)$DataBarang['id_barang'] . '">';
    include "_RingkasanBarang.php";

    // Hitung data turunan; nama tabel hanya berasal dari kode program
    $hitung = function ($tabel) use ($Conn, $DataBarang) {
        $stmt = $Conn->prepare("SELECT COUNT(*) AS jumlah FROM `{$tabel}` WHERE id_barang = ?");
        $stmt->bind_param("i", $DataBarang['id_barang']);
        $stmt->execute();
        $jumlah = (int)$stmt->get_result()->fetch_assoc()['jumlah'];
        $stmt->close();
        return $jumlah;
    };
    $turunan = [];
    foreach (['barang_harga' => 'harga jual', 'barang_satuan' => 'satuan multi', 'barang_foto' => 'foto', 'barang_bacth' => 'kode batch', 'barang_diskon' => 'diskon', 'stok_opename_barang' => 'rincian stok opname', 'transaksi_bulk' => 'isi keranjang transaksi'] as $tabel => $label) {
        $jumlah = $hitung($tabel);
        if ($jumlah > 0) {
            $turunan[] = FormatAngka($jumlah) . ' ' . $label;
        }
    }
    BarisDetail('Ikut Terhapus', $turunan ? implode('<br>', $turunan) : '-');

    // Rincian transaksi menyimpan salinan kode dan nama barang sehingga riwayatnya tetap terbaca
    $rincian = $hitung('transaksi_rincian');
    if ($rincian > 0) {
        BarisDetail('Tetap Tersimpan', FormatAngka($rincian) . ' rincian transaksi');
    }
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    <?php echo PeringatanRiwayat($Conn, 'transaksi_rincian', 'id_barang', (int)$DataBarang['id_barang'], 'barang'); ?>
    Data yang dihapus tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus barang tersebut?
</div>
