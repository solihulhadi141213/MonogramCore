<?php
    // Validasi izin lalu tampilkan rincian yang akan dihapus
    $KodeIzin = 'Edit Stok Opname';
    include "../Akses/_ValidasiRequest.php";
    include "../Barang/_FungsiBarang.php";
    include "_FungsiStokOpname.php";
    [$DataSesi, $DataRincian] = AmbilRincianWajib($Conn);
    WajibSesiBerjalan($DataSesi);
    if ($DataRincian['id_stok_opename_barang'] === null) {
        PesanGagal('Barang ini belum dihitung pada sesi tersebut.');
    }
    echo '<input type="hidden" name="id_rincian" value="' . (int)$DataSesi['id_stok_opename'] . '-' . (int)$DataRincian['id_barang'] . '">';
    include "_RingkasanRincianOpname.php";
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    Hanya catatan hasil hitung yang dihapus. Stok barang <b>tidak dikembalikan</b> ke stok awal.<br>
    Apakah anda yakin akan menghapus rincian tersebut?
</div>
