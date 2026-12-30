<?php
    // Validasi izin lalu tampilkan ringkasan akun yang akan dihapus
    $KodeIzin = 'Delete Akses Pengguna';
    include "_ValidasiRequest.php";
    $DataAkses = AmbilDataWajib($Conn, 'akses', 'id_akses', 'Data akun');
    echo '<input type="hidden" name="id_akses" value="' . (int)$DataAkses['id_akses'] . '">';
    TampilFotoAkun($DataAkses['image_akses']);
    echo '<hr>';
    BarisDetail('Nama Lengkap', Esc($DataAkses['nama_akses']));
    BarisDetail('Nomor Kontak', Esc($DataAkses['kontak_akses'] ?: '-'));
    BarisDetail('Alamat Email', Esc($DataAkses['email_akses']));
    BarisDetail('Level Akses', Esc($DataAkses['akses']));
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    Izin, sesi login, dan log aktivitas akun ini akan ikut terhapus dan tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus akun tersebut?
</div>
