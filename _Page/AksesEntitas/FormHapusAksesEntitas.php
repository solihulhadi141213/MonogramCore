<?php
    // Validasi izin lalu tampilkan ringkasan level yang akan dihapus
    $KodeIzin = 'Delete Entitas Akses';
    include "../Akses/_ValidasiRequest.php";
    $DataEntitas = AmbilDataWajib($Conn, 'akses_entitas', 'uuid_akses_entitas', 'Data level akses');
    $stmt = $Conn->prepare("SELECT COUNT(*) AS jumlah FROM akses WHERE akses = ?");
    $stmt->bind_param("s", $DataEntitas['akses']);
    $stmt->execute();
    $JumlahPengguna = (int)$stmt->get_result()->fetch_assoc()['jumlah'];
    $stmt->close();
    echo '<input type="hidden" name="uuid_akses_entitas" value="' . Esc($DataEntitas['uuid_akses_entitas']) . '">';
    BarisDetail('Nama Level', Esc($DataEntitas['akses']));
    BarisDetail('Keterangan', nl2br(Esc($DataEntitas['keterangan'])));
    BarisDetail('Pengguna', $JumlahPengguna . ' Orang');
?>
<div class="alert alert-danger text-center mt-3">
    <b>Penting!</b><br>
    <?php if ($JumlahPengguna > 0) { ?>
        Level ini masih dipakai <?php echo $JumlahPengguna; ?> akun. Akun dan izinnya tidak ikut terhapus, tetapi levelnya tidak lagi terdaftar.<br>
    <?php } ?>
    Data yang sudah dihapus tidak dapat dikembalikan lagi.<br>
    Apakah anda yakin akan menghapus level tersebut?
</div>
