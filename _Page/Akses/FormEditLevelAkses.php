<?php
    // Validasi izin lalu tampilkan pilihan level akses
    $KodeIzin = 'Ijin Akses Pengguna';
    include "_ValidasiRequest.php";
    $DataAkses = AmbilDataWajib($Conn, 'akses', 'id_akses', 'Data akun');
    echo '<input type="hidden" name="id_akses" value="' . (int)$DataAkses['id_akses'] . '">';
    BarisDetail('Nama Lengkap', Esc($DataAkses['nama_akses']));
    BarisDetail('Level Saat Ini', Esc($DataAkses['akses']));
?>
<div class="row my-3">
    <div class="col-md-12">
        <label for="UbahLevelAkses">Level Akses Baru</label>
        <select name="akses" id="UbahLevelAkses" class="form-control" required>
            <?php echo OpsiLevelAkses($Conn, $DataAkses['akses']); ?>
        </select>
    </div>
</div>
<div class="alert alert-warning mb-3">
    <small>Semua izin akun ini akan diganti dengan fitur bawaan dari level yang dipilih.</small>
</div>
